<?php

namespace App\Models;

use App\Enums\HabitatType;
use Database\Factories\HabitatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A place that holds Blobs: Blob Box, Nursery or Open Field.
 * The database guarantees one Blob per slot and same-owner placement; it cannot check
 * `slot < capacity`, so moving Blobs must go through the habitat service (Milestone 4).
 */
#[Fillable(['user_id', 'type', 'capacity', 'position'])]
class Habitat extends Model
{
    /** @use HasFactory<HabitatFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => HabitatType::class,
            'capacity' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Blob, $this> */
    public function blobs(): HasMany
    {
        return $this->hasMany(Blob::class);
    }
}
