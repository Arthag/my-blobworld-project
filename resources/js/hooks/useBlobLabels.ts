import type { Blob } from '@/types/blob';
import type { Habitat } from '@/types/habitat';

import { useTranslation } from './useTranslation';

const DAY_MS = 24 * 60 * 60 * 1000;

/**
 * "2 d 4 h", "3 h 12 min" or "5 min": the two largest units, rounded up to the next minute so the
 * label never says "0 min" while time is left. Pure, so it can be tested without React.
 */
export function splitDuration(milliseconds: number): { days: number; hours: number; minutes: number } {
    const totalMinutes = Math.max(0, Math.ceil(milliseconds / 60000));
    return {
        days: Math.floor(totalMinutes / (24 * 60)),
        hours: Math.floor((totalMinutes % (24 * 60)) / 60),
        minutes: totalMinutes % 60,
    };
}

/** Translated text for Blobs and habitats, shared by every page that lists them. */
export function useBlobLabels() {
    const { t } = useTranslation();

    const habitatLabel = (habitat: Habitat): string =>
        t(`habitat.${habitat.type}`, { position: habitat.position });

    // Age is shown in whole days. Laravel derives the growth stage; the browser only displays it.
    const ageLabel = (blob: Blob): string => {
        const days = Math.max(0, Math.floor((Date.now() - Date.parse(blob.birthday)) / DAY_MS));
        if (days === 0) {
            return t('blobs.born_today');
        }
        return t(days === 1 ? 'blobs.age_day' : 'blobs.age_days', { count: days });
    };

    /** Time until `isoTimestamp` (e.g. blob.adultAt), counted against the browser clock. */
    const timeUntilLabel = (isoTimestamp: string): string => {
        const { days, hours, minutes } = splitDuration(Date.parse(isoTimestamp) - Date.now());
        const parts: string[] = [];
        if (days > 0) {
            parts.push(t('nursery.unit_days', { count: days }));
        }
        if (hours > 0 && parts.length < 2) {
            parts.push(t('nursery.unit_hours', { count: hours }));
        }
        if (minutes > 0 && parts.length < 2 && days === 0) {
            parts.push(t('nursery.unit_minutes', { count: minutes }));
        }
        return parts.length > 0 ? parts.join(' ') : t('nursery.less_than_minute');
    };

    return { habitatLabel, ageLabel, timeUntilLabel };
}
