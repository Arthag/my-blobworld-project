import { Head } from '@inertiajs/react';

import AppLayout from '@/components/AppLayout';
import { BlobRenderProvider, BlobViewer } from '@/components/blobs';
import { useTranslation } from '@/hooks/useTranslation';
import type { Blob } from '@/types/blob';
import type { Habitat } from '@/types/habitat';

interface BlobsIndexProps {
    blobs: Blob[];
    habitats: Habitat[];
}

const DAY_MS = 24 * 60 * 60 * 1000;

export default function Index({ blobs, habitats }: BlobsIndexProps) {
    const { t } = useTranslation();

    const habitatLabel = (habitat: Habitat) => t(`habitat.${habitat.type}`, { position: habitat.position });

    // Age is shown in whole days. Laravel derives the growth stage; the browser only displays it.
    function ageLabel(blob: Blob): string {
        const days = Math.max(0, Math.floor((Date.now() - Date.parse(blob.birthday)) / DAY_MS));
        if (days === 0) {
            return t('blobs.born_today');
        }
        return t(days === 1 ? 'blobs.age_day' : 'blobs.age_days', { count: days });
    }

    function locationLabel(blob: Blob): string {
        const habitat = habitats.find((candidate) => candidate.id === blob.habitatId);
        return habitat ? habitatLabel(habitat) : t('blobs.not_placed');
    }

    return (
        <AppLayout>
            <BlobRenderProvider>
                <Head title={t('blobs.title')} />
                <main className="mx-auto max-w-6xl space-y-8 p-6">
                    <h1 className="text-3xl font-bold">{t('blobs.title')}</h1>

                    <section aria-label={t('blobs.habitats')}>
                        <ul className="flex flex-wrap gap-2 text-sm">
                            {habitats.map((habitat) => (
                                <li key={habitat.id} className="rounded-full border border-amber-300 px-3 py-1">
                                    {habitatLabel(habitat)}{' '}
                                    <span className="text-stone-500">
                                        {t('habitat.occupancy', { occupied: habitat.occupied, capacity: habitat.capacity })}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>

                    {blobs.length === 0 ? (
                        <p className="text-stone-600">{t('blobs.empty')}</p>
                    ) : (
                        <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                            {blobs.map((blob) => (
                                <li key={blob.id} className="rounded-xl border border-amber-200 p-2">
                                    <BlobViewer blob={blob} className="h-44 overflow-hidden rounded-lg" />
                                    <p className="mt-2 text-center font-semibold">{blob.name}</p>
                                    <p className="text-center text-xs text-stone-500">
                                        {t(`gender.${blob.gender}`)} · {t(`growth.${blob.growthStage}`)} · {ageLabel(blob)}
                                    </p>
                                    <p className="text-center text-xs text-stone-500">
                                        {t(`material.${blob.genes.meshMaterialModel}`)} · {t('blobs.size', { size: blob.genes.size.toFixed(1) })}
                                    </p>
                                    <p className="text-center text-xs font-medium text-stone-600">{locationLabel(blob)}</p>
                                </li>
                            ))}
                        </ul>
                    )}
                </main>
            </BlobRenderProvider>
        </AppLayout>
    );
}
