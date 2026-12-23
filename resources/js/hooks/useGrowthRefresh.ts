import { router } from '@inertiajs/react';
import { useEffect } from 'react';

import type { Blob } from '@/types/blob';

// setTimeout cannot wait longer than this (about 24.8 days).
const MAX_TIMEOUT_MS = 2_147_483_647;
// Clock skew between browser and server: wait a moment past the boundary before asking again.
const MARGIN_MS = 1_000;

/**
 * Growth stages are derived by Laravel from the server clock. While a page is open, reload the Blobs
 * once the next growth stage is due, so the stage, size and "ready to move" state update without a
 * manual refresh. The browser only schedules the reload; it never decides the stage itself.
 */
export function useGrowthRefresh(blobs: Blob[], only: string[] = ['blobs', 'habitats']): void {
    const next = blobs
        .map((blob) => (blob.nextStageAt ? Date.parse(blob.nextStageAt) : Number.POSITIVE_INFINITY))
        .reduce((earliest, time) => Math.min(earliest, time), Number.POSITIVE_INFINITY);

    useEffect(() => {
        if (!Number.isFinite(next)) {
            return;
        }
        // A boundary that is already past (browser clock ahead) is retried every 30 s at the earliest.
        const delay = Math.min(MAX_TIMEOUT_MS, Math.max(30_000, next - Date.now() + MARGIN_MS));
        const timer = window.setTimeout(() => router.reload({ only }), delay);
        return () => window.clearTimeout(timer);
        // `only` is a constant list in practice; the timer depends on the next boundary alone.
    }, [next]);
}
