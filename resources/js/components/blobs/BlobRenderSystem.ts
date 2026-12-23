import { Color, SRGBColorSpace, WebGLRenderer } from 'three';

import { BlobModel } from './BlobModel';

interface View {
    element: HTMLElement;
    model: BlobModel;
    /** Kept up to date by an IntersectionObserver, so off-screen views cost almost nothing. */
    visible: boolean;
    observer: IntersectionObserver;
}

export interface RenderStats {
    /** Registered views, whether visible or not. */
    views: number;
    /** Views drawn in the last frame. */
    drawn: number;
    /** Average frames per second over the last second or so. */
    fps: number;
    /** Average JavaScript time spent per frame, in milliseconds. GPU time is not included. */
    frameMs: number;
    drawCalls: number;
    triangles: number;
}

/** Views this far outside the viewport are still rendered, so they do not pop in while scrolling. */
const VISIBILITY_MARGIN = '80px';

/**
 * One shared WebGLRenderer, one canvas and one render loop per page
 * (docs/decisions.md section 3.4).
 *
 * The canvas is fixed to the viewport and sits behind the page content. Each registered view is a
 * transparent HTML element; the Blob is drawn into that element's rectangle using viewport and
 * scissor. Only views that intersect the visible viewport are rendered, and the loop stops while
 * no view is registered.
 */
export class BlobRenderSystem {
    private renderer: WebGLRenderer | null = null;
    private canvas: HTMLCanvasElement | null = null;
    private readonly views = new Set<View>();
    private frame = 0;
    private contextLost = false;
    private readonly clearColor = new Color();

    private lastFrameTime = 0;
    private avgFrameMs = 0;
    private avgFps = 0;
    private drawn = 0;
    private drawCalls = 0;
    private triangles = 0;

    private readonly onResize = (): void => this.resize();
    private readonly onContextLost = (event: Event): void => {
        // preventDefault tells the browser we want the context back.
        event.preventDefault();
        this.contextLost = true;
    };
    private readonly onContextRestored = (): void => {
        this.contextLost = false;
    };

    /** Creates the WebGL renderer. Views can be registered before or after this call. */
    mount(canvas: HTMLCanvasElement): void {
        this.canvas = canvas;
        this.renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true });
        this.renderer.outputColorSpace = SRGBColorSpace;
        this.renderer.info.autoReset = false;
        this.renderer.setScissorTest(true);
        this.resize();
        window.addEventListener('resize', this.onResize);
        canvas.addEventListener('webglcontextlost', this.onContextLost);
        canvas.addEventListener('webglcontextrestored', this.onContextRestored);
        this.ensureRunning();
    }

    unmount(): void {
        window.removeEventListener('resize', this.onResize);
        this.canvas?.removeEventListener('webglcontextlost', this.onContextLost);
        this.canvas?.removeEventListener('webglcontextrestored', this.onContextRestored);
        cancelAnimationFrame(this.frame);
        this.frame = 0;
        this.renderer?.dispose();
        this.renderer = null;
        this.canvas = null;
    }

    register(element: HTMLElement, model: BlobModel): () => void {
        const view: View = {
            element,
            model,
            visible: true,
            observer: new IntersectionObserver(
                (entries) => {
                    const latest = entries[entries.length - 1];
                    if (latest) {
                        view.visible = latest.isIntersecting;
                    }
                },
                { rootMargin: VISIBILITY_MARGIN },
            ),
        };
        view.observer.observe(element);
        this.views.add(view);
        this.ensureRunning();

        return () => {
            view.observer.disconnect();
            this.views.delete(view);
            model.dispose();
        };
    }

    get viewCount(): number {
        return this.views.size;
    }

    getStats(): RenderStats {
        return {
            views: this.views.size,
            drawn: this.drawn,
            fps: Math.round(this.avgFps),
            frameMs: Math.round(this.avgFrameMs * 100) / 100,
            drawCalls: this.drawCalls,
            triangles: this.triangles,
        };
    }

    private ensureRunning(): void {
        if (this.frame === 0 && this.renderer && this.views.size > 0) {
            this.lastFrameTime = 0;
            this.frame = requestAnimationFrame(this.render);
        }
    }

    private resize(): void {
        if (!this.renderer) {
            return;
        }
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        // updateStyle=true sets the canvas CSS size to exactly innerWidth x innerHeight pixels.
        // Using 100vh instead would be taller than the visible area on mobile browsers whose
        // address bar collapses, which would stretch the picture and misalign every Blob.
        this.renderer.setSize(window.innerWidth, window.innerHeight, true);
    }

    private readonly render = (now: number): void => {
        this.frame = 0;
        const renderer = this.renderer;
        if (!renderer) {
            return;
        }
        // Nothing to draw: stop the loop. register() starts it again.
        if (this.views.size === 0) {
            return;
        }
        this.frame = requestAnimationFrame(this.render);
        if (this.contextLost) {
            return;
        }

        const started = performance.now();
        const width = window.innerWidth;
        const height = window.innerHeight;
        const seconds = now / 1000;

        renderer.info.reset();
        renderer.setScissorTest(false);
        renderer.setClearColor(0x000000, 0);
        renderer.clear();
        renderer.setScissorTest(true);

        let drawn = 0;
        for (const view of this.views) {
            if (!view.visible) {
                continue;
            }
            const rect = view.element.getBoundingClientRect();
            const onScreen = rect.width > 0 && rect.height > 0
                && rect.bottom > 0 && rect.top < height
                && rect.right > 0 && rect.left < width;
            if (!onScreen) {
                continue;
            }

            // WebGL's origin is the bottom-left corner; DOM's is the top-left.
            const x = Math.floor(rect.left);
            const y = Math.floor(height - rect.bottom);
            const w = Math.floor(rect.width);
            const h = Math.floor(rect.height);

            renderer.setViewport(x, y, w, h);
            renderer.setScissor(x, y, w, h);
            this.clearColor.copy(view.model.background);
            renderer.setClearColor(this.clearColor, 1);
            renderer.clear();

            view.model.setAspect(w / h);
            view.model.animate(seconds);
            renderer.render(view.model.scene, view.model.camera);
            drawn++;
        }

        // Smoothed statistics for the prototype page's performance readout.
        const frameMs = performance.now() - started;
        this.avgFrameMs = this.avgFrameMs === 0 ? frameMs : this.avgFrameMs * 0.95 + frameMs * 0.05;
        if (this.lastFrameTime > 0) {
            const fps = 1000 / Math.max(1, now - this.lastFrameTime);
            this.avgFps = this.avgFps === 0 ? fps : this.avgFps * 0.95 + fps * 0.05;
        }
        this.lastFrameTime = now;
        this.drawn = drawn;
        this.drawCalls = renderer.info.render.calls;
        this.triangles = renderer.info.render.triangles;
    };
}
