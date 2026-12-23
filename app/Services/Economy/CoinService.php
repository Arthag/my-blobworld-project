<?php

namespace App\Services\Economy;

use App\Enums\CoinReason;
use App\Exceptions\InsufficientCoinsException;
use App\Models\CoinTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only place that changes a player's coins (docs/decisions.md 3.8).
 *
 * Every change is a ledger row (`coin_transactions`, append-only) plus an update of the cached
 * balance `users.coins`, in one transaction under a lock on the user row. The balance can never be
 * negative: a debit that would overdraw throws and writes nothing.
 *
 * Callers (breeding rewards in Milestone 8, purchases in Milestone 9) choose a CoinReason and are
 * responsible for not crediting the same event twice.
 */
class CoinService
{
    public function balance(User $user): int
    {
        return (int) User::query()->whereKey($user->id)->value('coins');
    }

    /** Adds coins and returns the ledger row. */
    public function credit(User $user, int $amount, CoinReason $reason): CoinTransaction
    {
        return $this->apply($user, $this->positive($amount), $reason);
    }

    /**
     * Removes coins and returns the ledger row.
     *
     * @throws InsufficientCoinsException
     */
    public function debit(User $user, int $amount, CoinReason $reason): CoinTransaction
    {
        return $this->apply($user, -$this->positive($amount), $reason);
    }

    private function apply(User $user, int $signedAmount, CoinReason $reason): CoinTransaction
    {
        return DB::transaction(function () use ($user, $signedAmount, $reason) {
            $balance = (int) User::query()->whereKey($user->id)->lockForUpdate()->value('coins');
            $newBalance = $balance + $signedAmount;

            if ($newBalance < 0) {
                throw new InsufficientCoinsException($balance, -$signedAmount);
            }

            User::query()->whereKey($user->id)->update(['coins' => $newBalance]);
            $user->coins = $newBalance;
            $user->syncOriginalAttribute('coins');

            return CoinTransaction::query()->create([
                'user_id' => $user->id,
                'amount' => $signedAmount,
                'balance_after' => $newBalance,
                'reason' => $reason,
            ]);
        });
    }

    private function positive(int $amount): int
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('The amount must be a positive whole number of coins.');
        }

        return $amount;
    }
}
