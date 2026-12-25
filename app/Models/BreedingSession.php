<?php

namespace App\Models;

use App\Casts\BlobGenesCast;
use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;

/**
 * One breeding session in a Breeding Box. Exactly two parents; the Breeding Box is not a habitat.
 * Rules and offspring generation: App\Services\Breeding\BreedingService.
 */
#[Fillable(['user_id', 'mother_id', 'father_id', 'offspring_id', 'offspring_gender', 'offspring_genes', 'started_at', 'ends_at', 'collected_at', 'status', 'offer_id', 'fee_paid'])]
// The stored offspring is a secret until the timer has finished: never serialize it by accident.
#[Hidden(['offspring_gender', 'offspring_genes'])]
class BreedingSession extends Model
{
    protected function casts(): array
    {
        return [
            'status' => BreedingSessionStatus::class,
            'offspring_gender' => BlobGender::class,
            'offspring_genes' => BlobGenesCast::class,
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

    /** @return BelongsTo<BreedingOffer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(BreedingOffer::class);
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
