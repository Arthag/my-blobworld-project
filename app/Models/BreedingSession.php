<?php

namespace App\Models;

use App\Enums\BreedingSessionStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;

/**
 * One breeding session in a Breeding Box. Exactly two parents; the Breeding Box is not a habitat.
 * Milestone 3 provides the structure only, the breeding rules come with Milestone 8.
 */
#[Fillable(['user_id', 'mother_id', 'father_id', 'offspring_id', 'started_at', 'ends_at', 'collected_at', 'status'])]
class BreedingSession extends Model
{
    protected function casts(): array
    {
        return [
            'status' => BreedingSessionStatus::class,
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'collected_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function breeder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Blob, $this> */
    public function mother(): BelongsTo
    {
        return $this->belongsTo(Blob::class, 'mother_id');
    }

    /** @return BelongsTo<Blob, $this> */
    public function father(): BelongsTo
    {
        return $this->belongsTo(Blob::class, 'father_id');
    }

    /** @return BelongsTo<Blob, $this> */
    public function offspring(): BelongsTo
    {
        return $this->belongsTo(Blob::class, 'offspring_id');
    }

    /** Finished but not yet collected. Derived from the clock, so no scheduler is needed. */
    public function isReady(?CarbonInterface $at = null): bool
    {
        return $this->status === BreedingSessionStatus::Active
            && $this->ends_at->lte($at ?? Date::now());
    }
}
