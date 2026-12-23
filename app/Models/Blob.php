<?php

namespace App\Models;

use App\Casts\BlobGenesCast;
use App\Enums\BlobGender;
use App\Enums\GrowthStage;
use Carbon\CarbonInterface;
use Database\Factories\BlobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    /** Blobs the player still owns. Released Blobs stay in the table for ancestry only. */
    public function scopeActive($query)
    {
        return $query->whereNull('released_at');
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
}
