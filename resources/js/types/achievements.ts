// Mirrors App\Http\Resources\AchievementResource. Laravel is the source of truth.

export interface AchievementSummary {
    /** Stable identifier, e.g. "masterbreeder". */
    key: string;
    /** Already translated by Laravel. */
    name: string;
    description: string;
    /** Placeholder icon (an emoji) until there are icon images. */
    icon: string;
}

export interface AchievementStatus extends AchievementSummary {
    unlocked: boolean;
    /** ISO 8601 UTC, null while locked. */
    unlockedAt: string | null;
    /** Only for count-based achievements. */
    progress: { current: number; target: number } | null;
}
