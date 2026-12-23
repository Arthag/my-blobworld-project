<?php

namespace App\Models;

use App\Services\Achievements\Achievement;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A player's unlocked achievement. Written only by AchievementService. */
#[Fillable(['user_id', 'achievement', 'unlocked_at'])]
class UserAchievement extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'achievement' => Achievement::class,
            'unlocked_at' => 'datetime',
        ];
    }
}
