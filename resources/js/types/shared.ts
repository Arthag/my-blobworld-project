// Props that Laravel shares with every page.
// Mirrors App\Http\Middleware\HandleInertiaRequests::share(); change both together.

export interface AuthUser {
    id: number;
    name: string;
    email: string;
}

export type Locale = 'en' | 'de';

export interface SharedProps {
    appName: string;
    auth: { user: AuthUser | null };
    locale: Locale;
    locales: Locale[];
    /** Flattened dot keys of lang/{locale}/app.php, e.g. "nav.blobs". */
    translations: Record<string, string>;
    [key: string]: unknown;
}
