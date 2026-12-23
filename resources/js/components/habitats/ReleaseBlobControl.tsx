import { useForm } from '@inertiajs/react';
import { useState } from 'react';

import { useTranslation } from '@/hooks/useTranslation';
import type { Blob } from '@/types/blob';

/**
 * Release button with a confirmation step. Shown only for Blobs Laravel says can be released
 * (`releaseBlockReason` is null); Laravel checks again on the server (BlobReleaseService).
 */
export default function ReleaseBlobControl({ blob }: { blob: Blob }) {
    const { t } = useTranslation();
    const form = useForm({});
    const [confirming, setConfirming] = useState(false);

    if (blob.releaseBlockReason) {
        return null;
    }

    function release() {
        form.post(`/blobs/${blob.id}/release`, {
            preserveScroll: true,
            onSuccess: () => setConfirming(false),
        });
    }

    const error = (form.errors as Record<string, string>).release;

    if (!confirming) {
        return (
            <div>
                <button
                    type="button"
                    onClick={() => setConfirming(true)}
                    className="w-full rounded border border-red-300 px-2 py-1 text-xs font-medium text-red-800 hover:bg-red-50"
                >
                    {t('release.action')}
                </button>
                {error && <p role="alert" className="mt-1 text-xs text-red-700">{error}</p>}
            </div>
        );
    }

    return (
        <div role="alertdialog" aria-label={t('release.title', { name: blob.name })} className="space-y-2 rounded-lg border border-red-300 bg-red-50 p-2">
            <p className="text-xs font-semibold text-red-900">{t('release.title', { name: blob.name })}</p>
            <p className="text-xs text-red-900">{t('release.body', { name: blob.name })}</p>
            <div className="flex gap-1">
                <button
                    type="button"
                    onClick={release}
                    disabled={form.processing}
                    className="flex-1 rounded bg-red-700 px-2 py-1 text-xs font-medium text-white disabled:opacity-50"
                >
                    {form.processing ? t('release.working') : t('release.confirm')}
                </button>
                <button
                    type="button"
                    onClick={() => setConfirming(false)}
                    disabled={form.processing}
                    className="flex-1 rounded border border-stone-400 bg-white px-2 py-1 text-xs font-medium"
                >
                    {t('release.cancel')}
                </button>
            </div>
            {error && <p role="alert" className="text-xs text-red-700">{error}</p>}
        </div>
    );
}
