<?php

namespace Tests\Feature;

use App\Enums\CoinReason;
use App\Exceptions\InsufficientCoinsException;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Services\Economy\CoinService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class CoinServiceTest extends TestCase
{
    use RefreshDatabase;

    private CoinService $coins;

    protected function setUp(): void
    {
        parent::setUp();
        $this->coins = app(CoinService::class);
        $this->travelTo(CarbonImmutable::parse('2026-06-10 12:00:00', 'UTC'));
    }

    public function test_new_players_start_with_no_coins(): void
    {
        $this->assertSame(0, $this->coins->balance(User::factory()->create()));
    }

    public function test_crediting_adds_coins_and_records_a_transaction(): void
    {
        $user = User::factory()->create();

        $transaction = $this->coins->credit($user, 10, CoinReason::BreedingReward);

        $this->assertSame(10, $this->coins->balance($user));
        $this->assertSame(10, $user->coins);
        $this->assertSame(10, $transaction->amount);
        $this->assertSame(10, $transaction->balance_after);
        $this->assertSame(CoinReason::BreedingReward, $transaction->reason);
        $this->assertSame('2026-06-10 12:00:00', $transaction->created_at->utc()->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('coin_transactions', [
            'user_id' => $user->id, 'amount' => 10, 'balance_after' => 10, 'reason' => 'breeding_reward',
        ]);
    }

    public function test_debiting_removes_coins_and_records_a_negative_transaction(): void
    {
        $user = User::factory()->create();
        $this->coins->credit($user, 30, CoinReason::AchievementReward);

        $transaction = $this->coins->debit($user, 12, CoinReason::BoxPurchase);

        $this->assertSame(18, $this->coins->balance($user));
        $this->assertSame(-12, $transaction->amount);
        $this->assertSame(18, $transaction->balance_after);
        $this->assertSame('box_purchase', $transaction->getRawOriginal('reason'));
    }

    public function test_the_ledger_adds_up_to_the_balance(): void
    {
        $user = User::factory()->create();
        $this->coins->credit($user, 10, CoinReason::BreedingReward);
        $this->coins->credit($user, 5, CoinReason::AchievementReward);
        $this->coins->debit($user, 7, CoinReason::BoxPurchase);

        $this->assertSame(3, CoinTransaction::where('user_id', $user->id)->count());
        $this->assertSame($this->coins->balance($user), (int) CoinTransaction::where('user_id', $user->id)->sum('amount'));
        $this->assertSame([10, 15, 8], CoinTransaction::where('user_id', $user->id)->orderBy('id')->pluck('balance_after')->all());
    }

    public function test_a_debit_that_would_overdraw_changes_nothing(): void
    {
        $user = User::factory()->create();
        $this->coins->credit($user, 5, CoinReason::BreedingReward);

        try {
            $this->coins->debit($user, 6, CoinReason::BoxPurchase);
            $this->fail('Expected InsufficientCoinsException');
        } catch (InsufficientCoinsException $exception) {
            $this->assertSame(5, $exception->balance);
            $this->assertSame(6, $exception->required);
        }

        $this->assertSame(5, $this->coins->balance($user));
        $this->assertSame(1, CoinTransaction::where('user_id', $user->id)->count());
    }

    public function test_spending_exactly_the_balance_is_allowed(): void
    {
        $user = User::factory()->create();
        $this->coins->credit($user, 5, CoinReason::BreedingReward);
        $this->coins->debit($user, 5, CoinReason::BoxPurchase);

        $this->assertSame(0, $this->coins->balance($user));
    }

    public function test_amounts_must_be_positive_whole_numbers(): void
    {
        $user = User::factory()->create();

        foreach ([0, -3] as $amount) {
            try {
                $this->coins->credit($user, $amount, CoinReason::BreedingReward);
                $this->fail('Expected InvalidArgumentException');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $this->coins->debit($user, 0, CoinReason::BoxPurchase);
    }

    public function test_the_database_refuses_a_negative_balance(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);
        $user->newQuery()->whereKey($user->id)->update(['coins' => -1]);
    }

    public function test_the_ledger_cannot_be_changed_or_deleted(): void
    {
        $user = User::factory()->create();
        $transaction = $this->coins->credit($user, 10, CoinReason::BreedingReward);

        try {
            $transaction->update(['amount' => 99]);
            $this->fail('Expected LogicException');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(QueryException::class);
        CoinTransaction::query()->whereKey($transaction->id)->update(['amount' => 99]);
    }

    public function test_the_database_refuses_to_delete_ledger_rows(): void
    {
        $user = User::factory()->create();
        $transaction = $this->coins->credit($user, 10, CoinReason::BreedingReward);

        $this->expectException(QueryException::class);
        CoinTransaction::query()->whereKey($transaction->id)->delete();
    }

    public function test_players_have_separate_balances(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->coins->credit($a, 10, CoinReason::BreedingReward);

        $this->assertSame(0, $this->coins->balance($b));
    }
}
