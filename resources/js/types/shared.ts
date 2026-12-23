import type { AchievementSummary } from './achievements';

// Props that Laravel shares with every page.
// Mirrors App\Http\Middleware\HandleInertiaRequests::share(); change both together.

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    /** Coin balance (App\Services\Economy\CoinService). */
    coins: number;
}

export type Locale = 'en' | 'de';

export interface SharedProps {
    appName: string;
    auth: { user: AuthUser | null };
    /** One-time messages from the previous request. */
    flash: {
        released: ReleasedFlash | null;
        collected: { coins: number; achievements: AchievementSummary[] } | null;
        purchased: { product: string } | null;
    };
    locale: Locale;
    locales: Locale[];
    /** Flattened dot keys of lang/{locale}/app.php, e.g. "nav.blobs". */
    translations: Record<string, string>;
    [key: string]: unknown;
}

/** Shown once after a Blob was released: names are already translated by Laravel. */
export interface ReleasedFlash {
    blobName: string;
    fruitName: string;
}
