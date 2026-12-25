<?php

namespace App\Services\Breeding;

use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use App\Enums\CoinReason;
use App\Enums\GrowthStage;
use App\Enums\HabitatType;
use App\Exceptions\BreedingException;
use App\Exceptions\InsufficientCoinsException;
use App\Models\Blob;
use App\Models\BreedingOffer;
use App\Models\BreedingSession;
use App\Models\User;
use App\Services\Achievements\AchievementService;
use App\Services\Economy\CoinService;
use App\Services\Genetics\OffspringGenerator;
use App\Services\Habitats\HabitatService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Starts and collects breeding sessions (docs/decisions.md sections 12 and 13).
 *
 * start():   checks the rules, generates the offspring once with the genetics service and stores it
 *            with the session. The birthday of the offspring is the scheduled end of the session.
 * collect(): in one transaction creates the offspring Blob in the Nursery, marks the session collected
 *            (which frees the parents) and credits the reward. A second request is refused.
 */
class BreedingService
{
    public function __construct(
        private readonly OffspringGenerator $generator,
        private readonly HabitatService $habitats,
        private readonly CoinService $coins,
        private readonly AchievementService $achievements,
    ) {}

    /**
     * Why this Blob cannot be a parent right now, ignoring gender and owner. Null when it can.
     *
     * @return BreedingException::*|null
     */
    public function blockReason(Blob $blob): ?string
    {
        if ($blob->isReleased()) {
            return BreedingException::RELEASED;
        }

        if ($blob->isBreeding()) {
            return BreedingException::ALREADY_BREEDING;
        }

        if ($blob->growthStage() !== GrowthStage::Adult) {
            return BreedingException::NOT_ADULT;
        }

        // Only Blobs placed in a Blob Box breed. Open Field and Nursery Blobs must be moved first.
        if ($blob->habitat?->type !== HabitatType::BlobBox) {
            return BreedingException::NOT_IN_BOX;
        }

        return null;
    }

    /** The player's running (not yet collected) session, if any. */
    public function activeSession(User $user): ?BreedingSession
    {
        return BreedingSession::query()
            ->where('user_id', $user->id)->where('status', BreedingSessionStatus::Active)->first();
    }

    /**
     * Starts a breeding session with two of the player's own Blobs.
     *
     * @throws BreedingException
     */
    public function start(User $user, Blob $mother, Blob $father): BreedingSession
    {
        if ($mother->id === $father->id) {
            throw new BreedingException(BreedingException::SAME_BLOB);
        }

        return $this->begin($user, $mother->id, $father->id, null);
    }

    /**
     * Starts a session with one of the player's own Blobs and the Blob of another player's live offer
     * (docs/decisions.md section 17). The breeder pays the offer's fee to the owner in the same transaction.
     * The pair is sorted into mother and father by gender.
     *
     * @throws BreedingException
     */
    public function startWithOffer(User $user, Blob $ownBlob, BreedingOffer $offer): BreedingSession
    {
        if ($offer->user_id === $user->id) {
            throw new BreedingException(BreedingException::OWN_OFFER);
        }

        return $this->begin($user, $ownBlob->id, $offer->blob_id, $offer->id);
    }

    private function begin(User $user, int $firstId, int $secondId, ?int $offerId): BreedingSession
    {
        try {
            return DB::transaction(function () use ($user, $firstId, $secondId, $offerId) {
                $offer = null;
                if ($offerId !== null) {
                    // Lock order for community breeding: both players (by id), then the Blobs (by id), then the offer.
                    // Offers are published in the same order (player, then Blob), so nothing can wait in a circle.
                    $ownerId = BreedingOffer::query()->whereKey($offerId)->value('user_id') ?? throw new BreedingException(BreedingException::OFFER_UNAVAILABLE);
                    $players = User::query()->whereIn('id', [$user->id, $ownerId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                }

                // Lock both parents in id order, so two requests can never wait on each other.
                $locked = Blob::query()->whereIn('id', [$firstId, $secondId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $first = $locked->get($firstId) ?? throw new BreedingException(BreedingException::NOT_OWNER);
                $second = $locked->get($secondId) ?? throw new BreedingException(BreedingException::NOT_OWNER);

                if ($offerId !== null) {
                    $offer = BreedingOffer::query()->lockForUpdate()->find($offerId);
                    if ($offer === null || ! $offer->isLive() || $offer->blob_id !== $secondId) {
                        throw new BreedingException(BreedingException::OFFER_UNAVAILABLE);
                    }
                }

                foreach ([$first, $second] as $parent) {
                    $expectedOwner = $offer !== null && $parent->id === $offer->blob_id ? $offer->user_id : $user->id;
                    if ($parent->user_id !== $expectedOwner) {
                        throw new BreedingException(BreedingException::NOT_OWNER);
                    }
                }

                if ($offer === null) {
                    // Solo breeding keeps the explicit roles of the request.
                    [$mother, $father] = [$first, $second];
                } else {
                    [$mother, $father] = $first->gender === BlobGender::Female ? [$first, $second] : [$second, $first];
                }
                if ($mother->gender !== BlobGender::Female || $father->gender !== BlobGender::Male) {
                    throw new BreedingException(BreedingException::WRONG_GENDER);
                }
                foreach ([$mother, $father] as $parent) {
                    if ($reason = $this->blockReason($parent)) {
                        throw new BreedingException($reason);
                    }
                }
                // The Breeding Box holds one pair until the offspring is collected.
                if ($this->activeSession($user) !== null) {
                    throw new BreedingException(BreedingException::BOX_BUSY);
                }

                if ($offer !== null) {
                    // Paid once, here: the payment and the session are created in this one transaction.
                    try {
                        $this->coins->debit($user, $offer->fee, CoinReason::CommunityFeePaid);
                    } catch (InsufficientCoinsException) {
                        throw new BreedingException(BreedingException::NOT_ENOUGH_COINS);
                    }
                    $this->coins->credit($players->get($offer->user_id), $offer->fee, CoinReason::CommunityFeeReceived);
                }

                $startedAt = Date::now();
                $endsAt = $startedAt->copy()->addMinutes((int) config('blobworld.breeding.duration_minutes'));
                $offspring = $this->generator->generate($mother->genes, $father->genes, $mother->id, $father->id, $endsAt);

                return BreedingSession::query()->create([
                    'user_id' => $user->id,
                    'mother_id' => $mother->id,
                    'father_id' => $father->id,
                    'offspring_gender' => $offspring->gender,
                    'offspring_genes' => $offspring->genes,
                    'started_at' => $startedAt,
                    'ends_at' => $endsAt,
                    'status' => BreedingSessionStatus::Active,
                    'offer_id' => $offer?->id,
                    'fee_paid' => $offer?->fee ?? 0,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Two requests raced past the checks; the database allows only one active session per player.
            throw new BreedingException(BreedingException::BOX_BUSY);
        }
    }

    /**
     * Creates the offspring in the Nursery and pays the reward. Returns the new Blob.
     *
     * @throws BreedingException
     */
    public function collect(User $user, BreedingSession $session): Blob
    {
        return $this->collectWithResult($user, $session)->offspring;
    }

    /**
     * Like collect(), and also reports the achievements this collection unlocked. They are evaluated in the
     * same transaction, so a collected session and its achievements never disagree.
     *
     * @throws BreedingException
     */
    public function collectWithResult(User $user, BreedingSession $session): CollectionResult
    {
        return DB::transaction(function () use ($user, $session) {
            $session = BreedingSession::query()->lockForUpdate()->findOrFail($session->id);

            if ($session->user_id !== $user->id) {
                throw new BreedingException(BreedingException::NOT_OWNER);
            }
            if ($session->status !== BreedingSessionStatus::Active) {
                throw new BreedingException(BreedingException::ALREADY_COLLECTED);
            }
            if (! $session->isReady()) {
                throw new BreedingException(BreedingException::NOT_READY);
            }

            $place = $this->habitats->reserveNurserySlot($user);
            if ($place === null) {
                // Nothing has been written: the session stays ready and the stored genes stay as they are.
                throw new BreedingException(BreedingException::NURSERY_FULL);
            }
            [$nursery, $slot] = $place;

            // The birthday is the scheduled end, even when the player collects later.
            $blob = Blob::query()->create([
                'user_id' => $user->id,
                'name' => null,
                'gender' => $session->offspring_gender,
                'birthday' => $session->ends_at,
                'genes' => $session->offspring_genes,
                'mother_id' => $session->mother_id,
                'father_id' => $session->father_id,
                'habitat_id' => $nursery->id,
                'slot' => $slot,
            ]);

            $session->update([
                'offspring_id' => $blob->id,
                'status' => BreedingSessionStatus::Collected,
                'collected_at' => Date::now(),
            ]);

            $this->coins->credit($user, (int) config('blobworld.breeding.reward_coins'), CoinReason::BreedingReward);

            return new CollectionResult($blob, $this->achievements->evaluate($user));
        });
    }
}
