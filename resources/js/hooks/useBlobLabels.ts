import type { Blob } from '@/types/blob';
import type { Habitat } from '@/types/habitat';

import { useTranslation } from './useTranslation';

const DAY_MS = 24 * 60 * 60 * 1000;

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

    return { habitatLabel, ageLabel };
}
