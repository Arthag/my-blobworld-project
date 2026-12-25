import { useState } from 'react';

import { BlobViewer } from '@/components/blobs';
import LightSwitch from '@/components/habitats/LightSwitch';
import MoveBlobControl from '@/components/habitats/MoveBlobControl';
import ReleaseBlobControl from '@/components/habitats/ReleaseBlobControl';
import { useBlobLabels } from '@/hooks/useBlobLabels';
import { useGrowthRefresh } from '@/hooks/useGrowthRefresh';
import { useFormat } from '@/hooks/useFormat';
import { useTranslation } from '@/hooks/useTranslation';
import type { Blob, LightingMode } from '@/types/blob';
import type { Habitat } from '@/types/habitat';

interface NurserySectionProps {
    /** All of the player's habitats: the Nursery is shown, the rest are move targets. */
    habitats: Habitat[];
    /** Blobs that are in the Nursery, ordered by slot. */
    blobs: Blob[];
}

/**
 * The Nursery: newborn Blobs with growth stage, age and the time until adulthood. Adults can move
 * out or be released. Must be rendered inside a BlobRenderProvider (the Breeding page provides it).
 */
export default function NurserySection({ habitats, blobs }: NurserySectionProps) {
    const { t, tc } = useTranslation();
    const format = useFormat();
    const { ageLabel, timeUntilLabel } = useBlobLabels();
    const nursery = habitats.find((habitat) => habitat.type === 'nursery');
    const [lighting, setLighting] = useState<LightingMode>('normal');

    useGrowthRefresh(blobs, ['nurseryBlobs', 'blobs', 'habitats']);

    // One tile per slot, so free spots are visible and a Blob keeps its position.
    const slots = Array.from({ length: nursery?.capacity ?? 0 }, (_, slot) => blobs.find((blob) => blob.slot === slot));

    return (
        <section aria-labelledby="nursery-heading" data-testid="nursery-section" className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="nursery-heading" className="text-2xl font-bold">{t('nursery.title')}</h2>
                    <p className="text-stone-600">{t('nursery.intro')}</p>
                    {nursery && (
                        <p className="text-stone-600" data-testid="nursery-occupancy">
                            {tc('nursery.occupancy', nursery.capacity, { occupied: nursery.occupied, capacity: nursery.capacity })}
                        </p>
                    )}
                </div>
                <LightSwitch scope="all" lighting={lighting} onChange={setLighting} />
            </div>

            {blobs.length === 0 && (
                <p
                    data-testid="nursery-empty"
                    className="rounded-xl border-2 border-dashed border-amber-300 p-6 text-center text-stone-600"
                >
                    {t('nursery.empty')}
                </p>
            )}

            <ul className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {slots.map((blob, slot) => (
                    <li key={slot} className="rounded-2xl border border-amber-200 p-3">
                        {blob ? (
                            <div data-testid="nursery-blob" data-growth-stage={blob.growthStage}>
                                <BlobViewer blob={blob} lighting={lighting} className="h-56 rounded-xl" />
                                <div className="mt-2 space-y-2">
                                    <p className="text-center text-lg font-semibold">{blob.name}</p>
                                    <p className="text-center text-sm text-stone-600">
                                        {t(`gender.${blob.gender}`)} · {t(`growth.${blob.growthStage}`)} · {ageLabel(blob)}
                                    </p>
                                    <p className="text-center text-xs text-stone-500">
                                        {t('nursery.size', { visual: format.number(blob.visualSize, 2), adult: format.number(blob.genes.size, 2) })}
                                    </p>
                                    {blob.growthStage === 'adult' ? (
                                        <p className="rounded-full bg-green-100 px-3 py-1 text-center text-xs font-medium text-green-900">
                                            {t('nursery.ready')}
                                        </p>
                                    ) : (
                                        <p className="rounded-full bg-amber-100 px-3 py-1 text-center text-xs font-medium text-amber-900">
                                            {t('nursery.time_left', { time: timeUntilLabel(blob.adultAt) })}
                                        </p>
                                    )}
                                    <MoveBlobControl blob={blob} habitats={habitats} />
                                    <ReleaseBlobControl blob={blob} />
                                </div>
                            </div>
                        ) : (
                            <div className="flex h-56 items-center justify-center rounded-xl border-2 border-dashed border-amber-300 text-sm text-stone-500">
                                {t('nursery.free_spot')}
                            </div>
                        )}
                    </li>
                ))}
            </ul>
        </section>
    );
}
