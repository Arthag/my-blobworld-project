<?php

namespace App\Services\Shop;

use App\Enums\CoinReason;
use App\Enums\HabitatType;
use App\Models\User;
use App\Services\Habitats\HabitatService;

/**
 * An additional Blob Box. Every player starts with `starter.blob_boxes` boxes and can buy up to
 * `shop.blob_box.max_purchases` more. The number bought is derived from the habitats the player owns, so
 * there is no counter that could drift. The price of the next box depends on that number.
 */
class BlobBoxProduct implements ShopProduct
{
    public function __construct(private readonly HabitatService $habitats) {}

    public function key(): string
    {
        return 'blob_box';
    }

    public function coinReason(): CoinReason
    {
        return CoinReason::BoxPurchase;
    }

    public function purchased(User $user): int
    {
        return max(0, $this->owned($user) - (int) config('blobworld.starter.blob_boxes'));
    }

    public function limit(): int
    {
        return (int) config('blobworld.shop.blob_box.max_purchases');
    }

    /** Price of the purchase with the given number of earlier purchases (0 = the first extra box). */
    public function priceFor(int $purchased): int
    {
        $prices = array_values(config('blobworld.shop.blob_box.prices'));

        return (int) ($prices[$purchased] ?? end($prices));
    }

    public function offer(User $user): ShopOffer
    {
        $purchased = $this->purchased($user);
        $limitReached = $purchased >= $this->limit();
        $price = $limitReached ? null : $this->priceFor($purchased);

        return new ShopOffer(
            key: $this->key(),
            price: $price,
            purchased: $purchased,
            limit: $this->limit(),
            limitReached: $limitReached,
            canAfford: $price !== null && (int) User::query()->whereKey($user->id)->value('coins') >= $price,
            details: [
                'owned' => $this->owned($user),
                'starter' => (int) config('blobworld.starter.blob_boxes'),
                'prices' => array_map(fn (int $purchase) => $this->priceFor($purchase), range(0, max(0, $this->limit() - 1))),
            ],
        );
    }

    public function fulfil(User $user): void
    {
        $this->habitats->addBlobBox($user);
    }

    private function owned(User $user): int
    {
        return $user->habitats()->where('type', HabitatType::BlobBox)->count();
    }
}
