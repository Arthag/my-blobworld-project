import { Head } from '@inertiajs/react';
import { useState } from 'react';

import AppLayout from '@/components/AppLayout';
import { BlobRenderProvider, BlobViewer } from '@/components/blobs';
import LightSwitch from '@/components/habitats/LightSwitch';
import MoveBlobControl from '@/components/habitats/MoveBlobControl';
import ReleaseBlobControl from '@/components/habitats/ReleaseBlobControl';
import { useBlobLabels } from '@/hooks/useBlobLabels';
import { useTranslation } from '@/hooks/useTranslation';
import type { Blob, LightingMode } from '@/types/blob';
import type { Habitat } from '@/types/habitat';

interface FieldProps {
    habitats: Habitat[];
    /** Blobs that are in the Open Field, ordered by slot. */
    blobs: Blob[];
}

export default function Field({ habitats, blobs }: FieldProps) {
    const { t, tc } = useTranslation();
    const { ageLabel } = useBlobLabels();
    const field = habitats.find((habitat) => habitat.type === 'open_field');
    const [lighting, setLighting] = useState<LightingMode>('normal');

    // One tile per slot, so free spots are visible and a Blob keeps its position.
    const slots = Array.from({ length: field?.capacity ?? 0 }, (_, slot) => blobs.find((blob) => blob.slot === slot));

    return (
        <AppLayout>
            <BlobRenderProvider>
                <Head title={t('field.title')} />
                <main className="mx-auto max-w-6xl space-y-6 p-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h1 className="text-3xl font-bold">{t('field.title')}</h1>
                            {field && (
                                <p className="text-stone-600" data-testid="field-occupancy">
                                    {tc('field.occupancy', field.capacity, { occupied: field.occupied, capacity: field.capacity })}
                                </p>
                            )}
                        </div>
                        <LightSwitch scope="all" lighting={lighting} onChange={setLighting} />
                    </div>

                    <ul className="grid grid-cols-2 items-start gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        {slots.map((blob, slot) => (
                            <li key={slot} className="rounded-xl border border-amber-200 p-2">
                                {blob ? (
                                    <>
                                        <BlobViewer blob={blob} lighting={lighting} className="h-36 rounded-lg" />
                                        <p className="mt-1 text-center font-semibold">{blob.name}</p>
                                        <p className="mb-2 text-center text-xs text-stone-600">
                                            {t(`gender.${blob.gender}`)} · {ageLabel(blob)}
                                        </p>
                                        <MoveBlobControl blob={blob} habitats={habitats} />
                                        <ReleaseBlobControl blob={blob} />
                                    </>
                                ) : (
                                    <div className="flex h-36 items-center justify-center rounded-lg border-2 border-dashed border-amber-300 text-xs text-stone-500">
                                        {t('field.free_spot')}
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                </main>
            </BlobRenderProvider>
        </AppLayout>
    );
}
