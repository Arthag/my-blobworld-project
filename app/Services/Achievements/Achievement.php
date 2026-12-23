<?php

namespace App\Services\Achievements;

/**
 * The achievement catalog (docs/decisions.md section 16). The case value is the stable identifier stored
 * in `user_achievements`. Names and descriptions are translations in lang/{locale}/achievements.php keyed
 * by the identifier. To add an achievement: add a case here, its translations, and its condition in
 * AchievementService::conditionMet().
 */
enum Achievement: string
{
    case HugeBlob = 'huge_blob';
    case SmallBlob = 'small_blob';
    case FirstBreed = 'first_breed';
    case Masterbreeder = 'masterbreeder';

    /** Placeholder icon until there are icon images. */
    public function icon(): string
    {
        return match ($this) {
            self::HugeBlob => '🐘',
            self::SmallBlob => '🐜',
            self::FirstBreed => '🥚',
            self::Masterbreeder => '🏆',
        };
    }

    /** Number of collected offspring needed, for achievements that show progress. Null for the others. */
    public function target(): ?int
    {
        return match ($this) {
            self::FirstBreed => 1,
            self::Masterbreeder => (int) config('blobworld.achievements.masterbreeder_offspring'),
            default => null,
        };
    }

    public function name(): string
    {
        return __("achievements.{$this->value}.name");
    }

    public function description(): string
    {
        return __("achievements.{$this->value}.description");
    }
}
