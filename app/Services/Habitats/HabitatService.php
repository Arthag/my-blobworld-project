<?php

namespace App\Services\Habitats;

use App\Enums\GrowthStage;
use App\Enums\HabitatType;
use App\Exceptions\BlobMoveException;
use App\Models\Blob;
use App\Models\Habitat;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Moves Blobs between habitats and enforces capacity (docs/decisions.md 3.1.1, 3.6).
 *
 * The database already guarantees one Blob per slot and same-owner placement. It cannot check
 * `slot < capacity`, so this service does: it locks the target habitat row, so two simultaneous
 * moves into the same habitat cannot both take the last free slot, and then picks the lowest free
 * slot below the capacity.
 */
class HabitatService
{
    /**
     * Why this Blob cannot be moved at all, or null when it may be moved. Independent of the target.
     *
     * @return BlobMoveException::*|null
     */
    public function lockReason(Blob $blob): ?string
    {
        if ($blob->isReleased()) {
            return BlobMoveException::RELEASED;
        }

        if ($blob->isBreeding()) {
            return BlobMoveException::BREEDING;
        }

        // A breeding offer must stay valid: the owner withdraws it first.
        if ($blob->isOffered()) {
            return BlobMoveException::OFFERED;
        }

        // Newborns stay in the Nursery until they are adults (docs/game-design.md section 7).
        if ($blob->habitat?->type === HabitatType::Nursery && $blob->growthStage() !== GrowthStage::Adult) {
            return BlobMoveException::NURSERY_NOT_ADULT;
        }

        return null;
    }

    /**
     * Moves the Blob into the habitat, into the lowest free slot.
     *
     * @throws BlobMoveException
     */
    public function move(Blob $blob, Habitat $target): Blob
    {
        return DB::transaction(function () use ($blob, $target) {
            // Lock order is always Blob, then habitat. Two moves can then never wait on each other.
            $blob = Blob::query()->with('habitat')->lockForUpdate()->findOrFail($blob->id);
            $target = Habitat::query()->lockForUpdate()->findOrFail($target->id);

            if ($blob->user_id !== $target->user_id) {
                throw new BlobMoveException(BlobMoveException::NOT_OWNER);
            }

            if ($reason = $this->lockReason($blob)) {
                throw new BlobMoveException($reason);
            }

            // Players cannot move Blobs into the Nursery: newborns arrive there from breeding.
            if ($target->type === HabitatType::Nursery) {
                throw new BlobMoveException(BlobMoveException::INVALID_TARGET);
            }

            if ($blob->habitat_id === $target->id) {
                return $blob;
            }

            $slot = $this->firstFreeSlot($target);
            if ($slot === null) {
                throw new BlobMoveException(BlobMoveException::HABITAT_FULL);
            }

            $blob->update(['habitat_id' => $target->id, 'slot' => $slot]);

            return $blob->load('habitat');
        });
    }

    /**
     * Adds one more Blob Box for the player: the next position, with the configured capacity.
     * Called by the shop after it has taken payment. The unique (user, type, position) index is the backstop
     * against two boxes with one position.
     */
    public function addBlobBox(User $user): Habitat
    {
        return DB::transaction(function () use ($user) {
            $position = (int) Habitat::query()
                ->where('user_id', $user->id)->where('type', HabitatType::BlobBox)->max('position') + 1;

            return Habitat::query()->create([
                'user_id' => $user->id,
                'type' => HabitatType::BlobBox,
                'capacity' => (int) config('blobworld.capacity.blob_box'),
                'position' => $position,
            ]);
        });
    }

    /**
     * A free Nursery slot for a newborn: the first of the player's Nurseries with room, as [habitat, slot],
     * or null when every Nursery is full. Locks the Nursery rows, so call it inside a transaction.
     * Newborns cannot arrive through move() (players may not move Blobs into the Nursery).
     *
     * @return array{0: Habitat, 1: int}|null
     */
    public function reserveNurserySlot(User $user): ?array
    {
        $nurseries = Habitat::query()
            ->where('user_id', $user->id)->where('type', HabitatType::Nursery)
            ->orderBy('position')->lockForUpdate()->get();

        foreach ($nurseries as $nursery) {
            $slot = $this->firstFreeSlot($nursery);
            if ($slot !== null) {
                return [$nursery, $slot];
            }
        }

        return null;
    }

    /** Lowest free slot below the capacity, or null when the habitat is full. */
    public function firstFreeSlot(Habitat $habitat): ?int
    {
        $taken = Blob::query()->where('habitat_id', $habitat->id)->pluck('slot')->all();

        for ($slot = 0; $slot < $habitat->capacity; $slot++) {
            if (! in_array($slot, $taken, true)) {
                return $slot;
            }
        }

        return null;
    }
}
