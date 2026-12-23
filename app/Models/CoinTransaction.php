<?php

namespace App\Models;

use App\Enums\CoinReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One line of a player's coin ledger. Append-only: rows are never changed or deleted. */
#[Fillable(['user_id', 'amount', 'balance_after', 'reason'])]
class CoinTransaction extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_after' => 'integer',
            'reason' => CoinReason::class,
        ];
    }

    protected static function booted(): void
    {
        // The database trigger is the real guard; this gives a clear error earlier.
        static::updating(fn () => throw new LogicException('Coin transactions are append-only.'));
        static::deleting(fn () => throw new LogicException('Coin transactions are append-only.'));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
