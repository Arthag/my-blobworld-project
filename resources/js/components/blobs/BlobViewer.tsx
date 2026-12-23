import { useEffect, useRef } from 'react';

import type { BlobAppearance, LightingMode } from '@/types/blob';

import { BlobModel } from './BlobModel';
import { useBlobRenderSystem } from './BlobRenderProvider';

interface BlobViewerProps {
    blob: BlobAppearance;
    lighting?: LightingMode;
    /** Multiplier on the adult size, reserved for growth stages (Milestone 6). */
    scale?: number;
    className?: string;
}

/**
 * Shows one Blob. Renders an empty element; the shared canvas behind the page draws the
 * Blob into this element's rectangle. Give it a size with `className`.
 *
 * The canvas sits behind the page content, so every ancestor between the viewer and the page
 * must have a transparent background, or it will paint over the Blob.
 */
export function BlobViewer({ blob, lighting = 'normal', scale = 1, className }: BlobViewerProps) {
    const system = useBlobRenderSystem();
    const elementRef = useRef<HTMLDivElement>(null);
    const modelRef = useRef<BlobModel | null>(null);

    // Always holds the latest props, so the register effect can read them without re-running.
    const latest = useRef({ blob, lighting, scale });
    latest.current = { blob, lighting, scale };

    useEffect(() => {
        const element = elementRef.current;
        if (!element) {
            return;
        }
        const initial = latest.current;
        const model = new BlobModel(initial.blob, initial.lighting, initial.scale);
        modelRef.current = model;
        const unregister = system.register(element, model);
        return () => {
            modelRef.current = null;
            unregister();
        };
    }, [system]);

    useEffect(() => {
        modelRef.current?.update(blob, lighting, scale);
    }, [blob, lighting, scale]);

    return (
        <div
            ref={elementRef}
            role="img"
            aria-label={`${blob.name}, ${blob.genes.meshMaterialModel} Blob`}
            className={className}
        />
    );
}
