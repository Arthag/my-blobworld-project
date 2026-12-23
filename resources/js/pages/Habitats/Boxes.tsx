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

interface BoxesProps {
    /** All of the player's habitats: the boxes are shown, the rest are move targets. */
    habitats: Habitat[];
    /** Blobs that are in a Blob Box. */
    blobs: Blob[];
}

export default function Boxes({ habitats, blobs }: BoxesProps) {
    const { t } = useTranslation();
    const { habitatLabel, ageLabel } = useBlobLabels();
    const boxes = habitats.filter((habitat) => habitat.type === 'blob_box');

    // Lighting is a display setting per box and is not stored: every box starts with the lights on.
    const [lighting, setLighting] = useState<Record<number, LightingMode>>({});
    const lightingOf = (box: Habitat): LightingMode => lighting[box.id] ?? 'normal';
    const allOn = boxes.every((box) => lightingOf(box) === 'normal');
    const setAll = (mode: LightingMode) => setLighting(Object.fromEntries(boxes.map((box) => [box.id, mode])));

    return (
        <AppLayout>
            <BlobRenderProvider>
                <Head title={t('boxes.title')} />
                <main className="mx-auto max-w-6xl space-y-6 p-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h1 className="text-3xl font-bold">{t('boxes.title')}</h1>
                        <LightSwitch scope="all" lighting={allOn ? 'normal' : 'gloom'} onChange={setAll} />
                    </div>

                    <ul className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {boxes.map((box) => {
                            const blob = blobs.find((candidate) => candidate.habitatId === box.id);
                            return (
                                <li key={box.id} className="rounded-2xl border border-amber-200 p-3">
                                    <div className="mb-2 flex items-center justify-between gap-2">
                                        <h2 className="font-semibold">{habitatLabel(box)}</h2>
                                        <LightSwitch lighting={lightingOf(box)} onChange={(mode) => setLighting({ ...lighting, [box.id]: mode })} />
                                    </div>

                                    {blob ? (
                                        <>
                                            <BlobViewer blob={blob} lighting={lightingOf(box)} className="h-56 rounded-xl" />
                                            <div className="mt-2 space-y-2">
                                                <p className="text-center text-lg font-semibold">{blob.name}</p>
                                                <p className="text-center text-sm text-stone-600">
                                                    {t(`gender.${blob.gender}`)} · {ageLabel(blob)}
                                                </p>
                                                {blob.isBreeding && (
                                                    <p className="rounded-full bg-amber-100 px-3 py-1 text-center text-xs font-medium text-amber-900">
                                                        {t('lock.breeding')}
                                                    </p>
                                                )}
                                                <MoveBlobControl blob={blob} habitats={habitats} />
                                                <ReleaseBlobControl blob={blob} />
                                            </div>
                                        </>
                                    ) : (
                                        <div className="flex h-56 items-center justify-center rounded-xl border-2 border-dashed border-amber-300 text-sm text-stone-500">
                                            {t('boxes.empty')}
                                        </div>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                </main>
            </BlobRenderProvider>
        </AppLayout>
    );
}
