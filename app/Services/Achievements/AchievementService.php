<?php

namespace App\Services\Achievements;

use App\Enums\BreedingSessionStatus;
use App\Models\BreedingSession;
use App\Models\User;
use App\Models\UserAchievement;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Decides which achievements a player has earned (docs/decisions.md section 16).
 *
 * Everything is derived from existing records, never from counters: "offspring" are the player's
 * breeding sessions with status `collected`, and the size of an offspring is read from its Blob row.
 * That is why offspring collected before this feature existed count too, why releasing a Blob changes
 * nothing, and why starter Blobs and uncollected sessions never count.
 *
 * evaluate() is idempotent. An unlock is one `user_achievements` row (unique per player and
 * achievement, written with ON CONFLICT DO NOTHING), so repeated calls never unlock twice.
 */
class AchievementService
{
    /** Collected offspring of the player: the base of every breeding achievement. */
    public function offspringCount(User $user): int
    {
        return $this->collectedSessions($user)->count();
    }

    /**
     * Unlocks every achievement whose condition is met and returns the newly unlocked ones.
     *
     * @return list<Achievement>
     */
    public function evaluate(User $user): array
    {
        return DB::transaction(function () use ($user) {
            $unlocked = [];
            $count = $this->offspringCount($user);

            foreach (Achievement::cases() as $achievement) {
                if (! $this->conditionMet($user, $achievement, $count)) {
                    continue;
                }

                $inserted = DB::table('user_achievements')->insertOrIgnore([
                    'user_id' => $user->id,
                    'achievement' => $achievement->value,
                    'unlocked_at' => now(),
                ]);

                if ($inserted === 1) {
                    $unlocked[] = $achievement;
                }
            }

            return $unlocked;
        });
    }

    /**
     * Every achievement with the player's state, in catalog order.
     *
     * @return Collection<int, array{achievement: Achievement, unlockedAt: ?CarbonInterface, current: ?int, target: ?int}>
     */
    public function overview(User $user): Collection
    {
        $unlocked = UserAchievement::query()->where('user_id', $user->id)->get()->keyBy(fn ($row) => $row->achievement->value);
        $count = $this->offspringCount($user);

        return collect(Achievement::cases())->map(fn (Achievement $achievement) => [
            'achievement' => $achievement,
            'unlockedAt' => $unlocked->get($achievement->value)?->unlocked_at,
            'target' => $achievement->target(),
            // Progress never shows more than the target.
            'current' => $achievement->target() === null ? null : min($count, $achievement->target()),
        ]);
    }

    private function conditionMet(User $user, Achievement $achievement, int $offspringCount): bool
    {
        return match ($achievement) {
            Achievement::FirstBreed, Achievement::Masterbreeder => $offspringCount >= $achievement->target(),
            // Sizes are stored rounded to 3 decimals and clamped to [min, max], so a Blob that reached the limit
            // has exactly the limit as its size. Comparing with >= / <= only guards against configuration changes.
            Achievement::HugeBlob => $this->hasOffspringWithSize('>=', (float) config('blobworld.size.max'), $user),
            Achievement::SmallBlob => $this->hasOffspringWithSize('<=', (float) config('blobworld.size.min'), $user),
        };
    }

    /** The inherited adult size (`genes.size`), whatever the growth stage and whether or not the Blob was released. */
    private function hasOffspringWithSize(string $operator, float $size, User $user): bool
    {
        return $this->collectedSessions($user)
            ->join('blobs', 'blobs.id', '=', 'breeding_sessions.offspring_id')
            ->whereRaw("(blobs.genes->>'size')::numeric {$operator} ?", [$size])
            ->exists();
    }

    /** @return Builder<BreedingSession> */
    private function collectedSessions(User $user): Builder
    {
        return BreedingSession::query()
            ->where('breeding_sessions.user_id', $user->id)
            ->where('breeding_sessions.status', BreedingSessionStatus::Collected)
            ->whereNotNull('breeding_sessions.offspring_id');
    }
}
