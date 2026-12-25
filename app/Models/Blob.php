<?php

namespace App\Models;

use App\Casts\BlobGenesCast;
use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use App\Enums\GrowthStage;
use Carbon\CarbonInterface;
use Database\Factories\BlobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Date;

#[Fillable(['user_id', 'name', 'gender', 'birthday', 'genes', 'mother_id', 'father_id', 'habitat_id', 'slot', 'released_at'])]
class Blob extends Model
{
    /** @use HasFactory<BlobFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'gender' => BlobGender::class,
            'birthday' => 'datetime',
            'genes' => BlobGenesCast::class,
            'released_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Blob, $this> */
    public function mother(): BelongsTo
    {
        return $this->belongsTo(self::class, 'mother_id');
    }

    /** @return BelongsTo<Blob, $this> */
    public function father(): BelongsTo
    {
        return $this->belongsTo(self::class, 'father_id');
    }

    /** @return BelongsTo<Habitat, $this> */
    public function habitat(): BelongsTo
    {
        return $this->belongsTo(Habitat::class);
    }

    /** @return HasMany<BreedingSession, $this> */
    public function sessionsAsMother(): HasMany
    {
        return $this->hasMany(BreedingSession::class, 'mother_id');
    }

    /** @return HasMany<BreedingSession, $this> */
    public function sessionsAsFather(): HasMany
    {
        return $this->hasMany(BreedingSession::class, 'father_id');
    }

    /** @return HasMany<BreedingOffer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(BreedingOffer::class);
    }

    /**
     * Adds `breeding_as_mother`, `breeding_as_father`, `is_offered` and the two breeding statistics in the
     * same query, so a list of Blobs does not need extra queries per Blob.
     *
     * A Blob is "breeding" (locked) while it is a parent of an active session and either
     *  - its owner started that session: the lock lasts until the offspring is collected, or
     *  - someone else started it through a community offer: the lock ends at the session's `ends_at`
     *    (docs/decisions.md section 17). The lock is derived from the clock, so collecting an older session
     *    can never release the lock of a newer one.
     */
    public function scopeWithBreedingState($query)
    {
        $now = Date::now();
        $locking = fn ($sessions) => $sessions->where('status', BreedingSessionStatus::Active)
            ->where(fn ($q) => $q->whereColumn('breeding_sessions.user_id', 'blobs.user_id')->orWhere('breeding_sessions.ends_at', '>', $now));

        return $query->withExists([
            'sessionsAsMother as breeding_as_mother' => $locking,
            'sessionsAsFather as breeding_as_father' => $locking,
            'offers as is_offered' => fn ($offers) => $offers->whereNull('withdrawn_at'),
        ])->withBreedStats();
    }

    /** SQL: sessions of this Blob (any status except cancelled) that its owner started. */
    private const PERSONAL_BREED_SQL = "(select count(*) from breeding_sessions bs where (bs.mother_id = blobs.id or bs.father_id = blobs.id) and bs.status <> 'cancelled' and bs.user_id = blobs.user_id)";

    /** SQL: sessions of this Blob that another player started through a community offer. */
    private const COMMUNITY_BREED_SQL = "(select count(*) from breeding_sessions bs where (bs.mother_id = blobs.id or bs.father_id = blobs.id) and bs.status <> 'cancelled' and bs.user_id <> blobs.user_id)";

    /**
     * Adds `personal_breed_count` and `community_breed_count`. Both are counted from breeding_sessions,
     * the source of truth, so they can be verified or rebuilt at any time and include history from before
     * Milestone 10. A session counts once, from the moment it starts.
     */
    public function scopeWithBreedStats($query)
    {
        if (empty($query->getQuery()->columns)) {
            $query->select('blobs.*');
        }

        return $query->selectRaw(self::PERSONAL_BREED_SQL.' as personal_breed_count')
            ->selectRaw(self::COMMUNITY_BREED_SQL.' as community_breed_count');
    }

    /** Only Blobs that were used by other players at least $min times. */
    public function scopeWhereCommunityBreedsAtLeast($query, int $min)
    {
        return $query->whereRaw('('.self::COMMUNITY_BREED_SQL.') >= ?', [$min]);
    }

    /** @return array{personal: int, community: int, total: int} */
    public function breedStats(): array
    {
        if (! array_key_exists('personal_breed_count', $this->attributes)) {
            $fresh = static::query()->whereKey($this->id)->withBreedStats()->first();
            $this->attributes['personal_breed_count'] = $fresh?->getAttribute('personal_breed_count') ?? 0;
            $this->attributes['community_breed_count'] = $fresh?->getAttribute('community_breed_count') ?? 0;
        }
        $personal = (int) $this->attributes['personal_breed_count'];
        $community = (int) $this->attributes['community_breed_count'];

        return ['personal' => $personal, 'community' => $community, 'total' => $personal + $community];
    }

    /** Has a live breeding offer. Uses the flag from scopeWithBreedingState() when loaded. */
    public function isOffered(): bool
    {
        if (array_key_exists('is_offered', $this->attributes)) {
            return (bool) $this->attributes['is_offered'];
        }

        return $this->offers()->whereNull('withdrawn_at')->exists();
    }

    /** Locked by a session (see scopeWithBreedingState for the rule). Uses the loaded flags when present. */
    public function isBreeding(): bool
    {
        if (array_key_exists('breeding_as_mother', $this->attributes)) {
            return (bool) ($this->attributes['breeding_as_mother'] || $this->attributes['breeding_as_father']);
        }

        return $this->lockingSessions()->exists();
    }

    /** When a community session frees this Blob; null when it is free or locked until its owner collects. */
    public function lockedUntil(): ?CarbonInterface
    {
        $locks = $this->lockingSessions()->get(['user_id', 'ends_at']);
        if ($locks->isEmpty() || $locks->contains(fn ($session) => $session->user_id === $this->user_id)) {
            return null;
        }

        return $locks->max('ends_at');
    }

    /** @return Builder<BreedingSession> */
    private function lockingSessions()
    {
        $now = Date::now();

        return BreedingSession::query()->where('status', BreedingSessionStatus::Active)
            ->where(fn ($q) => $q->where('mother_id', $this->id)->orWhere('father_id', $this->id))
            ->where(fn ($q) => $q->where('user_id', $this->user_id)->orWhere('ends_at', '>', $now));
    }

    /** Blobs the player still owns. Released Blobs stay in the table for ancestry only. */
    public function scopeActive($query)
    {
        return $query->whereNull('released_at');
    }

    /** The Blob's own name, or the default name for its gender in the current language. */
    public function displayName(): string
    {
        return $this->name ?? __('blobs.default_name.'.$this->gender->value);
    }

    public function isReleased(): bool
    {
        return $this->released_at !== null;
    }

    /**
     * Growth stage at the given moment (default: now, server clock, UTC).
     * A birthday in the future (an unfinished breeding session) counts as a baby.
     */
    public function growthStage(?CarbonInterface $at = null): GrowthStage
    {
        $at ??= Date::now();
        $ageInDays = $this->birthday->diffInDays($at, false);

        if ($ageInDays < (float) config('blobworld.growth.juvenile_after_days')) {
            return GrowthStage::Baby;
        }

        if ($ageInDays < (float) config('blobworld.growth.adult_after_days')) {
            return GrowthStage::Juvenile;
        }

        return GrowthStage::Adult;
    }

    /** Whole seconds since the birthday at the given moment (default: now). Never negative. */
    public function ageInSeconds(?CarbonInterface $at = null): int
    {
        $at ??= Date::now();

        return max(0, (int) floor($this->birthday->diffInSeconds($at, false)));
    }

    /** The moment the Blob becomes an adult. */
    public function adultAt(): CarbonInterface
    {
        $days = (float) config('blobworld.growth.adult_after_days');

        return $this->birthday->toImmutable()->addSeconds((int) round($days * 86400));
    }

    /** When the growth stage changes next (the visual size jumps then), or null for adults. */
    public function nextStageAt(?CarbonInterface $at = null): ?CarbonInterface
    {
        return match ($this->growthStage($at)) {
            GrowthStage::Baby => $this->birthday->toImmutable()
                ->addSeconds((int) round((float) config('blobworld.growth.juvenile_after_days') * 86400)),
            GrowthStage::Juvenile => $this->adultAt(),
            GrowthStage::Adult => null,
        };
    }

    /** Seconds until adulthood, 0 for adults. */
    public function secondsUntilAdult(?CarbonInterface $at = null): int
    {
        $at ??= Date::now();

        return max(0, (int) ceil($at->diffInSeconds($this->adultAt(), false)));
    }

    /**
     * Size to draw: the inherited adult size (stored, never changed) times the growth-stage multiplier.
     * Rounded to 4 decimals so the JSON output is stable.
     */
    public function visualSize(?CarbonInterface $at = null): float
    {
        return round($this->genes->size * $this->growthStage($at)->sizeMultiplier(), 4);
    }
}
