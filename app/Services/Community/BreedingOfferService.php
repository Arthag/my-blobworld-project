<?php

namespace App\Services\Community;

use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use App\Exceptions\BreedingException;
use App\Exceptions\OfferException;
use App\Models\Blob;
use App\Models\BreedingOffer;
use App\Models\BreedingSession;
use App\Models\User;
use App\Services\Breeding\BreedingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Publishes, withdraws and lists community breeding offers (docs/decisions.md section 17).
 *
 * Publishing locks the player's row first and then the Blob (the same order community breeding uses), checks
 * that the Blob could breed right now, and counts the player's live offers, so the limit of three cannot be
 * exceeded by two simultaneous requests. Withdrawing is always possible, also while a session is running.
 */
class BreedingOfferService
{
    public const PAGE_SIZE = 20;

    public function __construct(private readonly BreedingService $breeding) {}

    public function maxOffers(): int
    {
        return (int) config('blobworld.community.max_offers');
    }

    /** @throws OfferException|BreedingException */
    public function publish(User $user, Blob $blob, int $fee): BreedingOffer
    {
        if ($fee < (int) config('blobworld.community.fee_min') || $fee > (int) config('blobworld.community.fee_max')) {
            throw new OfferException(OfferException::INVALID_FEE);
        }

        try {
            return DB::transaction(function () use ($user, $blob, $fee) {
                User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $blob = Blob::query()->with('habitat')->lockForUpdate()->findOrFail($blob->id);

                if ($blob->user_id !== $user->id) {
                    throw new OfferException(OfferException::NOT_OWNER);
                }
                // Only a Blob that could breed right now (adult, in a Blob Box, not released, not breeding).
                if ($reason = $this->breeding->blockReason($blob)) {
                    throw new BreedingException($reason);
                }
                if ($blob->offers()->live()->exists()) {
                    throw new OfferException(OfferException::ALREADY_OFFERED);
                }
                if ($user->breedingOffers()->live()->count() >= $this->maxOffers()) {
                    throw new OfferException(OfferException::LIMIT_REACHED);
                }

                return BreedingOffer::query()->create(['user_id' => $user->id, 'blob_id' => $blob->id, 'fee' => $fee]);
            });
        } catch (UniqueConstraintViolationException) {
            throw new OfferException(OfferException::ALREADY_OFFERED);
        }
    }

    /** @throws OfferException */
    public function withdraw(User $user, BreedingOffer $offer): void
    {
        DB::transaction(function () use ($user, $offer) {
            $offer = BreedingOffer::query()->lockForUpdate()->findOrFail($offer->id);

            if ($offer->user_id !== $user->id) {
                throw new OfferException(OfferException::NOT_OWNER);
            }
            if (! $offer->isLive()) {
                throw new OfferException(OfferException::ALREADY_WITHDRAWN);
            }

            // Sessions that already used the offer are not touched: they stay valid.
            $offer->update(['withdrawn_at' => Date::now()]);
        });
    }

    /** The player's own live offers, newest first, with the Blob and its breeding state. */
    public function ownOffers(User $user): Collection
    {
        return $this->withBlob($user->breedingOffers()->live())->orderByDesc('id')->get()->tap(fn ($offers) => $this->attachAvailability($offers));
    }

    /**
     * Other players' live offers, newest first.
     *
     * @param  array{gender?: ?string, owner?: ?string, min_community?: ?int}  $filters
     */
    public function browse(User $viewer, array $filters, int $page = 1): LengthAwarePaginator
    {
        $query = $this->withBlob(BreedingOffer::query()->live()->where('user_id', '<>', $viewer->id))
            ->whereHas('blob', fn ($blobs) => $blobs->whereNull('released_at'));

        if (in_array($filters['gender'] ?? null, array_column(BlobGender::cases(), 'value'), true)) {
            $query->whereHas('blob', fn ($blobs) => $blobs->where('gender', $filters['gender']));
        }
        if (filled($filters['owner'] ?? null)) {
            $term = addcslashes(trim((string) $filters['owner']), '%_\\');
            $query->whereHas('owner', fn ($owners) => $owners->where('name', 'ilike', "%{$term}%"));
        }
        if (($filters['min_community'] ?? null) !== null && $filters['min_community'] > 0) {
            $query->whereHas('blob', fn ($blobs) => $blobs->whereCommunityBreedsAtLeast((int) $filters['min_community']));
        }

        $paginator = $query->orderByDesc('id')->paginate(self::PAGE_SIZE, page: $page);
        $this->attachAvailability($paginator->getCollection());

        return $paginator;
    }

    /** Own Blobs that can be published now: adult, in a Blob Box, not breeding, not yet offered. */
    public function offerableBlobs(User $user): Collection
    {
        return $user->blobs()->active()->with('habitat')->withBreedingState()
            ->orderBy('habitat_id')->orderBy('id')->get()
            ->filter(fn (Blob $blob) => ! $blob->isOffered() && $this->breeding->blockReason($blob) === null)->values();
    }

    private function withBlob($query)
    {
        return $query->with([
            'owner:id,name',
            'blob' => fn ($blobs) => $blobs->with('habitat')->withBreedingState(),
        ]);
    }

    /**
     * Sets `availability` on every offer: `available` (can be used right now) and `availableAt` (when a
     * community session will free the Blob, null when it is free or locked until its owner collects).
     * One query for the whole page.
     *
     * @param  \Illuminate\Support\Collection<int, BreedingOffer>  $offers
     */
    private function attachAvailability($offers): void
    {
        $blobIds = $offers->pluck('blob_id')->all();
        $sessions = $blobIds === [] ? collect() : BreedingSession::query()
            ->where('status', BreedingSessionStatus::Active)
            ->where(fn ($q) => $q->whereIn('mother_id', $blobIds)->orWhereIn('father_id', $blobIds))
            ->get(['user_id', 'mother_id', 'father_id', 'ends_at']);
        $now = Date::now();

        foreach ($offers as $offer) {
            $locks = $sessions->filter(fn ($s) => ($s->mother_id === $offer->blob_id || $s->father_id === $offer->blob_id)
                && ($s->user_id === $offer->blob->user_id || $s->ends_at->gt($now)));
            $ownerLock = $locks->contains(fn ($s) => $s->user_id === $offer->blob->user_id);

            $offer->setAttribute('availability', [
                'available' => $locks->isEmpty(),
                'availableAt' => $locks->isEmpty() || $ownerLock ? null : $locks->max('ends_at'),
            ]);
        }
    }
}
