import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import AppLayout from '@/components/AppLayout';
import { BlobRenderProvider, BlobViewer } from '@/components/blobs';
import NurserySection from '@/components/habitats/NurserySection';
import { formatCountdown, useCountdown } from '@/hooks/useCountdown';
import { useBlobLabels } from '@/hooks/useBlobLabels';
import { useTranslation } from '@/hooks/useTranslation';
import type { Blob, BlobGender } from '@/types/blob';
import type { BreedingSession } from '@/types/breeding';
import type { Habitat } from '@/types/habitat';

interface BreedingProps {
    /** The running session, or null when the Breeding Box is free. */
    session: BreedingSession | null;
    /** Blobs that can be chosen as parents right now (adult, in a Blob Box). Empty while a session runs. */
    blobs: Blob[];
    /** Blobs in the Nursery. */
    nurseryBlobs: Blob[];
    habitats: Habitat[];
}

export default function Index({ session, blobs, nurseryBlobs, habitats }: BreedingProps) {
    const { t } = useTranslation();

    return (
        <AppLayout>
            <BlobRenderProvider>
                <Head title={t('breeding.title')} />
                <main className="mx-auto max-w-6xl space-y-10 p-6">
                    <section aria-labelledby="breeding-box-heading" data-testid="breeding-box-section" className="space-y-4">
                        <div>
                            <h1 className="sr-only">{t('breeding.title')}</h1>
                            <h2 id="breeding-box-heading" className="text-2xl font-bold">{t('breeding.box_title')}</h2>
                            <p className="text-stone-600">{t(session ? 'breeding.intro_running' : 'breeding.intro')}</p>
                        </div>
                        {session ? <RunningSession session={session} /> : <ParentSelection blobs={blobs} />}
                    </section>

                    <NurserySection habitats={habitats} blobs={nurseryBlobs} />
                </main>
            </BlobRenderProvider>
        </AppLayout>
    );
}

function ParentSelection({ blobs }: { blobs: Blob[] }) {
    const { t } = useTranslation();
    const form = useForm({ mother_id: '', father_id: '' });
    const hasPair = blobs.some((blob) => blob.gender === 'female') && blobs.some((blob) => blob.gender === 'male');
    const errors = form.errors as Record<string, string>;

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/breeding', { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="space-y-6">
            {!hasPair && (
                <p role="status" data-testid="no-pair" className="rounded-xl border-2 border-dashed border-amber-300 bg-amber-50 p-4 text-stone-700">
                    {t('breeding.no_pair')}
                </p>
            )}
            <div className="grid gap-6 lg:grid-cols-2">
                <ParentColumn
                    gender="female"
                    blobs={blobs.filter((blob) => blob.gender === 'female')}
                    selected={form.data.mother_id}
                    onSelect={(id) => form.setData('mother_id', id)}
                />
                <ParentColumn
                    gender="male"
                    blobs={blobs.filter((blob) => blob.gender === 'male')}
                    selected={form.data.father_id}
                    onSelect={(id) => form.setData('father_id', id)}
                />
            </div>
            {errors.breeding && <p role="alert" className="text-sm text-red-700">{errors.breeding}</p>}
            <button
                type="submit"
                disabled={form.processing || form.data.mother_id === '' || form.data.father_id === ''}
                className="rounded-full bg-stone-800 px-5 py-2 font-medium text-white disabled:opacity-40"
            >
                {t('breeding.start')}
            </button>
            <p>
                <Link href="/community" className="text-sm font-medium text-stone-700 underline">{t('community.to_community')}</Link>
            </p>
        </form>
    );
}

function ParentColumn({ gender, blobs, selected, onSelect }: {
    gender: BlobGender;
    blobs: Blob[];
    selected: string;
    onSelect: (id: string) => void;
}) {
    const { t } = useTranslation();
    const { ageLabel } = useBlobLabels();

    return (
        <fieldset>
            <legend className="mb-2 text-xl font-semibold">{t(`breeding.pick_${gender}`)}</legend>
            {blobs.length === 0 ? (
                <p data-testid={`no-${gender}`} className="rounded-xl border-2 border-dashed border-amber-300 p-4 text-sm text-stone-600">
                    {t(`breeding.none_${gender}`)}
                </p>
            ) : (
                <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    {blobs.map((blob) => {
                        const isSelected = selected === String(blob.id);
                        return (
                            <li key={blob.id}>
                                <label
                                    className={`block rounded-xl border-2 p-2 text-center ${
                                        isSelected ? 'border-stone-800' : 'border-amber-200'
                                    } cursor-pointer hover:border-amber-400`}
                                >
                                    <input
                                        type="radio"
                                        name={`${gender}-parent`}
                                        value={blob.id}
                                        checked={isSelected}
                                        onChange={() => onSelect(String(blob.id))}
                                        className="sr-only"
                                    />
                                    <BlobViewer blob={blob} className="h-28 rounded-lg" />
                                    <span className="mt-1 block text-sm font-semibold">{blob.name}</span>
                                    <span className="block text-xs text-stone-600">
                                        {t(`growth.${blob.growthStage}`)} · {ageLabel(blob)}
                                    </span>
                                </label>
                            </li>
                        );
                    })}
                </ul>
            )}
        </fieldset>
    );
}

function RunningSession({ session }: { session: BreedingSession }) {
    const { t, tc } = useTranslation();
    const form = useForm({});
    const remaining = useCountdown(session.secondsRemaining, session.ready, ['session']);
    const errors = form.errors as Record<string, string>;

    function collect() {
        form.post(`/breeding/${session.id}/collect`, { preserveScroll: true });
    }

    return (
        <section aria-label={t('breeding.title')} className="space-y-4">
            {session.community && (
                <p data-testid="session-community" className="text-sm text-stone-700">
                    {t('community.session_info', { owner: session.community.ownerName, fee: tc('coins.count', session.community.fee) })}
                </p>
            )}
            <div className="relative rounded-2xl border border-amber-200 p-4">
                <div className="grid grid-cols-3 items-end gap-3">
                    <Parent blob={session.mother} />
                    <div className="text-center">
                        {session.offspring ? (
                            <div data-testid="offspring">
                                <BlobViewer
                                    blob={{
                                        id: 1_000_000 + session.id,
                                        name: session.offspring.name,
                                        genes: session.offspring.genes,
                                        growthMultiplier: session.offspring.growthMultiplier,
                                    }}
                                    className="h-40 rounded-lg"
                                />
                                <p className="mt-1 text-sm font-semibold">{session.offspring.name}</p>
                            </div>
                        ) : (
                            <div className="flex h-40 items-center justify-center text-5xl text-stone-400" aria-hidden="true">?</div>
                        )}
                    </div>
                    <Parent blob={session.father} />
                </div>

                {/* The curtain: two halves that close over the Box while the timer runs and slide away
                    (scaleX to 0, so nothing overflows) when it has finished. */}
                <div aria-hidden="true" className="pointer-events-none absolute inset-0 flex" data-testid="curtain" data-open={session.ready}>
                    <div className={`h-full w-1/2 origin-left rounded-l-2xl bg-red-800 transition-transform duration-1000 motion-reduce:transition-none ${session.ready ? 'scale-x-0' : 'scale-x-100'}`} />
                    <div className={`h-full w-1/2 origin-right rounded-r-2xl bg-red-800 transition-transform duration-1000 motion-reduce:transition-none ${session.ready ? 'scale-x-0' : 'scale-x-100'}`} />
                </div>
            </div>

            {session.ready ? (
                <div className="space-y-2">
                    <p className="font-medium text-green-900" data-testid="breeding-ready">{t('breeding.ready')}</p>
                    <button
                        type="button"
                        onClick={collect}
                        disabled={form.processing}
                        className="rounded-full bg-green-700 px-5 py-2 font-medium text-white disabled:opacity-50"
                    >
                        {t('breeding.collect')}
                    </button>
                    {errors.collect && <p role="alert" className="text-sm text-red-700">{errors.collect}</p>}
                </div>
            ) : (
                <p className="text-lg" data-testid="breeding-countdown" aria-live="off">
                    {t('breeding.remaining', { time: formatCountdown(remaining) })}
                </p>
            )}
        </section>
    );
}

function Parent({ blob }: { blob: Blob }) {
    const { t } = useTranslation();

    return (
        <div className="text-center">
            <BlobViewer blob={blob} className="h-40 rounded-lg" />
            <p className="mt-1 text-sm font-semibold">{blob.name}</p>
            <p className="text-xs text-stone-600">{t(`gender.${blob.gender}`)}</p>
        </div>
    );
}
