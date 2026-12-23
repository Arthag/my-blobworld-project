<?php

namespace App\Models;

use App\Casts\BlobGenesCast;
use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use App\Enums\GrowthStage;
use Carbon\CarbonInterface;
use Database\Factories\BlobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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

    /**
     * Adds the `breeding_as_mother` and `breeding_as_father` flags in the same query, so a list of
     * Blobs does not need one extra query per Blob to know who is currently breeding.
     */
    public function scopeWithBreedingState($query)
    {
        return $query->withExists([
            'sessionsAsMother as breeding_as_mother' => fn ($sessions) => $sessions->where('status', BreedingSessionStatus::Active),
            'sessionsAsFather as breeding_as_father' => fn ($sessions) => $sessions->where('status', BreedingSessionStatus::Active),
        ]);
    }

    /** Part of a running breeding session. Uses the flags from scopeWithBreedingState() when loaded. */
    public function isBreeding(): bool
    {
        if (array_key_exists('breeding_as_mother', $this->attributes)) {
            return (bool) ($this->attributes['breeding_as_mother'] || $this->attributes['breeding_as_father']);
        }

        return $this->sessionsAsMother()->where('status', BreedingSessionStatus::Active)->exists()
            || $this->sessionsAsFather()->where('status', BreedingSessionStatus::Active)->exists();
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
