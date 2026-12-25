<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A player's offer to let others breed with one of their Blobs for a fee (docs/game-design.md section 14).
 * Live until `withdrawn_at` is set. Created and withdrawn by App\Services\Community\BreedingOfferService.
 */
#[Fillable(['user_id', 'blob_id', 'fee', 'withdrawn_at'])]
class BreedingOffer extends Model
{
    protected function casts(): array
    {
        return ['fee' => 'integer', 'withdrawn_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Blob, $this> */
    public function blob(): BelongsTo
    {
        return $this->belongsTo(Blob::class);
    }

    public function scopeLive($query)
    {
        return $query->whereNull('withdrawn_at');
    }

    public function isLive(): bool
    {
        return $this->withdrawn_at === null;
    }
}
