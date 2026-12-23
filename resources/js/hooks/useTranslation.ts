import { usePage } from '@inertiajs/react';

import type { SharedProps } from '@/types/shared';

export type Replacements = Record<string, string | number>;

/**
 * Translations come from Laravel (lang/{locale}/app.php) through the shared Inertia props.
 * `:name` placeholders are replaced from `replacements`. A missing key renders as the key
 * itself, which makes gaps easy to spot.
 */
export function useTranslation() {
    const { translations, locale } = usePage<SharedProps>().props;

    function t(key: string, replacements: Replacements = {}): string {
        let text = translations[key] ?? key;
        for (const [name, value] of Object.entries(replacements)) {
            text = text.replaceAll(`:${name}`, String(value));
        }
        return text;
    }

    return { t, locale };
}
