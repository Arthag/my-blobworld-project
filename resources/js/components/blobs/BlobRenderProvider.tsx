import { createContext, useContext, useEffect, useRef, useState, type ReactNode } from 'react';

import { BlobRenderSystem } from './BlobRenderSystem';

const BlobRenderContext = createContext<BlobRenderSystem | null>(null);

interface BlobRenderProviderProps {
    children: ReactNode;
}

/**
 * Creates the shared canvas and render system for a page. Wrap every page that shows Blobs
 * in exactly one provider; all BlobViewers inside share its renderer.
 */
export function BlobRenderProvider({ children }: BlobRenderProviderProps) {
    const canvasRef = useRef<HTMLCanvasElement>(null);
    // The system does no WebGL work until mount(), so creating it during render is safe.
    const [system] = useState(() => new BlobRenderSystem());

    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) {
            return;
        }
        system.mount(canvas);
        return () => system.unmount();
    }, [system]);

    return (
        <BlobRenderContext.Provider value={system}>
            <canvas
                ref={canvasRef}
                aria-hidden="true"
                className="pointer-events-none fixed inset-0 z-0 h-screen w-screen"
            />
            {children}
        </BlobRenderContext.Provider>
    );
}

export function useBlobRenderSystem(): BlobRenderSystem {
    const system = useContext(BlobRenderContext);
    if (!system) {
        throw new Error('BlobViewer must be rendered inside a BlobRenderProvider.');
    }
    return system;
}
