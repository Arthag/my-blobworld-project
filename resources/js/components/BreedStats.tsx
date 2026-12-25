import { useTranslation } from '@/hooks/useTranslation';
import type { Blob } from '@/types/blob';

/** Personal, community and total breeds of a Blob (counted by Laravel from breeding sessions). */
export default function BreedStats({ blob }: { blob: Blob }) {
    const { t } = useTranslation();

    return (
        <dl className="mt-1 grid grid-cols-3 gap-1 text-center text-xs text-stone-600" data-testid="breed-stats">
            <div><dt>{t('stats.personal')}</dt><dd className="font-semibold text-stone-800" data-testid="personal-breeds">{blob.personalBreedCount}</dd></div>
            <div><dt>{t('stats.community')}</dt><dd className="font-semibold text-stone-800" data-testid="community-breeds">{blob.communityBreedCount}</dd></div>
            <div><dt>{t('stats.total')}</dt><dd className="font-semibold text-stone-800" data-testid="total-breeds">{blob.totalBreedCount}</dd></div>
        </dl>
    );
}
