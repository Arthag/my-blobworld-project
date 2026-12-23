import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { useBlobLabels } from '@/hooks/useBlobLabels';
import { useTranslation } from '@/hooks/useTranslation';
import type { Blob } from '@/types/blob';
import type { Habitat } from '@/types/habitat';

interface MoveBlobControlProps {
    blob: Blob;
    habitats: Habitat[];
}

/**
 * Lets the player move a Blob to another Blob Box or the Open Field. Full habitats are shown but
 * disabled. This is only a convenience: Laravel decides whether the move is allowed and answers
 * with an error message otherwise (App\Services\Habitats\HabitatService).
 */
export default function MoveBlobControl({ blob, habitats }: MoveBlobControlProps) {
    const { t } = useTranslation();
    const { habitatLabel } = useBlobLabels();
    const form = useForm({ habitat_id: '' });

    if (blob.lockReason) {
        return <p className="text-center text-xs font-medium text-amber-800">{t(`lock.${blob.lockReason}`)}</p>;
    }

    // Players cannot move Blobs into the Nursery.
    const targets = habitats.filter((habitat) => habitat.type !== 'nursery' && habitat.id !== blob.habitatId);
    const hasRoom = targets.some((habitat) => habitat.occupied < habitat.capacity);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(`/blobs/${blob.id}/move`, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <form onSubmit={submit} className="space-y-1">
            <div className="flex gap-1">
                <select
                    aria-label={`${t('move.label')}: ${blob.name}`}
                    value={form.data.habitat_id}
                    onChange={(event) => form.setData('habitat_id', event.target.value)}
                    className="min-w-0 flex-1 rounded border border-stone-300 bg-white px-1 py-1 text-xs"
                >
                    <option value="">{hasRoom ? t('move.label') : t('move.none')}</option>
                    {targets.map((habitat) => {
                        const full = habitat.occupied >= habitat.capacity;
                        return (
                            <option key={habitat.id} value={habitat.id} disabled={full}>
                                {habitatLabel(habitat)} ({habitat.occupied}/{habitat.capacity}){full ? ` – ${t('move.full')}` : ''}
                            </option>
                        );
                    })}
                </select>
                <button
                    type="submit"
                    disabled={form.processing || form.data.habitat_id === ''}
                    className="rounded bg-stone-800 px-2 py-1 text-xs font-medium text-white disabled:opacity-40"
                >
                    {t('move.submit')}
                </button>
            </div>
            {form.errors.habitat_id && (
                <p role="alert" className="text-xs text-red-700">{form.errors.habitat_id}</p>
            )}
        </form>
    );
}
