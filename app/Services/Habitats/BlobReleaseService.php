<?php

namespace App\Services\Habitats;

use App\Enums\FruitType;
use App\Enums\GrowthStage;
use App\Exceptions\BlobReleaseException;
use App\Models\Blob;
use App\Models\Item;
use App\Models\User;
use App\Services\Economy\InventoryService;
use App\Services\Genetics\Dice;
use App\Services\Genetics\RandomSource;
use Illuminate\Support\Facades\DB;

/**
 * Releases a Blob and gives the player one random fruit (docs/game-design.md sections 8 and 10).
 *
 * Release and reward happen in one transaction. The Blob row is locked first, and a Blob that is
 * already released is refused, so a repeated request can never pay out twice. The Blob keeps its row
 * and its parent links (ancestry); only its location is cleared and `released_at` is set.
 */
class BlobReleaseService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly RandomSource $random,
    ) {}

    /**
     * Why this Blob cannot be released right now, or null. Used by the resource and by release().
     *
     * @return BlobReleaseException::*|null
     */
    public function blockReason(Blob $blob): ?string
    {
        if ($blob->isReleased()) {
            return BlobReleaseException::ALREADY_RELEASED;
        }

        if ($blob->isBreeding()) {
            return BlobReleaseException::BREEDING;
        }

        if ($blob->isOffered()) {
            return BlobReleaseException::OFFERED;
        }

        if ($blob->growthStage() !== GrowthStage::Adult) {
            return BlobReleaseException::NOT_ADULT;
        }

        return null;
    }

    /**
     * @return Item the fruit the player received
     *
     * @throws BlobReleaseException
     */
    public function release(User $user, Blob $blob): Item
    {
        return DB::transaction(function () use ($user, $blob) {
            $blob = Blob::query()->lockForUpdate()->findOrFail($blob->id);

            if ($blob->user_id !== $user->id) {
                throw new BlobReleaseException(BlobReleaseException::NOT_OWNER);
            }

            if ($reason = $this->blockReason($blob)) {
                throw new BlobReleaseException($reason);
            }

            $fruit = Item::forFruit(Dice::pick($this->random, FruitType::cases()));

            $blob->update(['habitat_id' => null, 'slot' => null, 'released_at' => now()]);
            $this->inventory->add($user, $fruit);

            return $fruit;
        });
    }
}
