import { useEffect, useRef } from 'react';

import type { BlobAppearance, LightingMode } from '@/types/blob';

import { BlobModel } from './BlobModel';
import { useBlobRenderSystem } from './BlobRenderProvider';

interface BlobViewerProps {
    blob: BlobAppearance;
    lighting?: LightingMode;
    /** Extra multiplier on top of the growth stage (blob.growthMultiplier), e.g. for previews. */
    scale?: number;
    className?: string;
}

/**
 * Shows one Blob. Renders an empty element; the shared canvas behind the page draws the
 * Blob into this element's rectangle. Give it a size with `className`.
 *
 * The canvas sits behind the page content and can only draw rectangles. Rounded corners therefore
 * show the page background (amber-50, see AppLayout) instead of the Blob scene.
 *
 * Do not add `overflow-hidden` to a viewer: it would also clip the corner overlay. Use `rounded-*` only.
 *
 * Every ancestor between the viewer and the page
 * must have a transparent background, or it will paint over the Blob.
 */
export function BlobViewer({ blob, lighting = 'normal', scale = 1, className }: BlobViewerProps) {
    const system = useBlobRenderSystem();
    const elementRef = useRef<HTMLDivElement>(null);
    const modelRef = useRef<BlobModel | null>(null);

    // Always holds the latest props, so the register effect can read them without re-running.
    const effectiveScale = scale * (blob.growthMultiplier ?? 1);
    const latest = useRef({ blob, lighting, scale: effectiveScale });
    latest.current = { blob, lighting, scale: effectiveScale };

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
        modelRef.current?.update(blob, lighting, effectiveScale);
    }, [blob, lighting, effectiveScale]);

    return (
        <div
            ref={elementRef}
            role="img"
            aria-label={`${blob.name}, ${blob.genes.meshMaterialModel} Blob`}
            className={`relative ${className ?? ''}`}
        >
            {/* The canvas can only draw rectangles. This overlay fills the area outside the rounded
                corners with the page color; clip-path keeps the fill inside the viewer. */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 rounded-[inherit] shadow-[0_0_0_24px_var(--color-amber-50)] [clip-path:inset(0)]"
            />
        </div>
    );
}
