<?php

namespace App\Http\Resources;

use App\Services\Achievements\Achievement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrored by `AchievementStatus` in resources/js/types/achievements.ts. Wraps one row of
 * AchievementService::overview().
 */
class AchievementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Achievement $achievement */
        $achievement = $this['achievement'];

        return [
            ...self::summary($achievement),
            'unlocked' => $this['unlockedAt'] !== null,
            'unlockedAt' => $this['unlockedAt']?->toIso8601ZuluString(),
            // Progress for count-based achievements, otherwise null.
            'progress' => $this['target'] === null ? null : ['current' => $this['current'], 'target' => $this['target']],
        ];
    }

    /** @return array{key: string, name: string, description: string, icon: string} */
    public static function summary(Achievement $achievement): array
    {
        return [
            'key' => $achievement->value,
            'name' => $achievement->name(),
            'description' => $achievement->description(),
            'icon' => $achievement->icon(),
        ];
    }
}
