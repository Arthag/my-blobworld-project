import { useTranslation } from './useTranslation';

/**
 * Locale-aware number, date and time formatting. Stored and transmitted timestamps stay UTC ISO strings;
 * only the display changes with the language ("1.234,5" and "10. Juni 2026" in German).
 */
export function useFormat() {
    const { locale } = useTranslation();

    return {
        /** A number with the locale's separators, e.g. size 1.4 -> "1,4" in German. */
        number: (value: number, digits?: number): string =>
            new Intl.NumberFormat(locale, digits === undefined ? {} : { minimumFractionDigits: digits, maximumFractionDigits: digits }).format(value),
        /** A calendar date. Dates of stored events are shown in UTC, as stored. */
        date: (iso: string): string => new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeZone: 'UTC' }).format(new Date(iso)),
        /** A clock time in the player's own time zone, e.g. when a breeding finishes. */
        time: (iso: string): string => new Intl.DateTimeFormat(locale, { timeStyle: 'short' }).format(new Date(iso)),
    };
}
