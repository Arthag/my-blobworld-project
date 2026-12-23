<?php

namespace App\Services\Shop;

use App\Exceptions\InsufficientCoinsException;
use App\Exceptions\ShopException;
use App\Models\User;
use App\Services\Economy\CoinService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The shop (docs/decisions.md section 16). Products implement ShopProduct and are registered in products().
 *
 * purchase() runs in one transaction that starts by locking the player's row. The same lock is what
 * CoinService takes, so all purchases and coin changes of one player are serialized: two simultaneous
 * requests cannot both pass the limit or price check. The client sends how many it had bought when it
 * loaded the page (`$expectedPurchased`); if that is out of date, for example a double click or a repeated
 * request, the purchase is refused instead of buying the next product by accident.
 */
class ShopService
{
    public function __construct(
        private readonly CoinService $coins,
        private readonly BlobBoxProduct $blobBox,
    ) {}

    /** @return array<string, ShopProduct> */
    public function products(): array
    {
        return [$this->blobBox->key() => $this->blobBox];
    }

    public function product(string $key): ShopProduct
    {
        return $this->products()[$key] ?? throw new InvalidArgumentException("Unknown shop product: {$key}");
    }

    /** @return list<ShopOffer> */
    public function offers(User $user): array
    {
        return array_values(array_map(fn (ShopProduct $product) => $product->offer($user), $this->products()));
    }

    /**
     * @throws ShopException
     */
    public function purchase(User $user, string $productKey, int $expectedPurchased): ShopOffer
    {
        $product = $this->product($productKey);

        return DB::transaction(function () use ($user, $product, $expectedPurchased) {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $offer = $product->offer($user);

            if ($offer->purchased !== $expectedPurchased) {
                throw new ShopException(ShopException::STALE);
            }
            if ($offer->limitReached) {
                throw new ShopException(ShopException::LIMIT_REACHED);
            }

            try {
                $this->coins->debit($user, $offer->price, $product->coinReason());
            } catch (InsufficientCoinsException) {
                throw new ShopException(ShopException::NOT_ENOUGH_COINS);
            }

            $product->fulfil($user);

            return $product->offer($user);
        });
    }
}
