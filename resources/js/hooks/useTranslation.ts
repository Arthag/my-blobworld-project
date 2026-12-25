import { usePage } from '@inertiajs/react';

import { translate } from '@/lib/translate';
import type { Replacements } from '@/lib/translate';
import type { SharedProps } from '@/types/shared';

export type { Replacements } from '@/lib/translate';

const reported = new Set<string>();

/** In development a missing key is reported once in the console, so gaps are found while working on a page. */
function reportMissing(key: string): void {
    if (import.meta.env.DEV && !reported.has(key)) {
        reported.add(key);
        console.warn(`[i18n] Missing translation key: ${key}`);
    }
}

/**
 * Translations come from Laravel (lang/{locale}/app.php) through the shared Inertia props.
 * - `t(key, replacements)`: `:name` placeholders are replaced; numbers are formatted for the locale.
 * - `tc(key, count, replacements)`: picks the plural form for `count` (Laravel's `{1} one|[2,*] many` syntax)
 *   and fills `:count`.
 * A missing key renders as the key itself, which makes gaps easy to spot.
 */
export function useTranslation() {
    const { translations, locale } = usePage<SharedProps>().props;

    function t(key: string, replacements: Replacements = {}): string {
        return translate(translations, locale, key, replacements, undefined, reportMissing);
    }

    function tc(key: string, count: number, replacements: Replacements = {}): string {
        return translate(translations, locale, key, replacements, count, reportMissing);
    }

    return { t, tc, locale };
}
