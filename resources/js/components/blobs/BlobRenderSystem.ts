import { Color, SRGBColorSpace, WebGLRenderer } from 'three';

import { BlobModel } from './BlobModel';

interface View {
    element: HTMLElement;
    model: BlobModel;
}

/**
 * One shared WebGLRenderer, one canvas and one render loop per page
 * (docs/decisions.md section 3.4).
 *
 * The canvas is fixed to the viewport and sits behind the page content. Each registered view is a
 * transparent HTML element; the Blob is drawn into that element's rectangle using viewport and
 * scissor. Only views that intersect the visible viewport are rendered.
 */
export class BlobRenderSystem {
    private renderer: WebGLRenderer | null = null;
    private canvas: HTMLCanvasElement | null = null;
    private readonly views = new Set<View>();
    private frame = 0;
    private readonly clearColor = new Color();
    private readonly onResize = (): void => this.resize();

    /** Creates the WebGL renderer. Views can be registered before or after this call. */
    mount(canvas: HTMLCanvasElement): void {
        this.canvas = canvas;
        this.renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true });
        this.renderer.outputColorSpace = SRGBColorSpace;
        this.renderer.setScissorTest(true);
        this.resize();
        window.addEventListener('resize', this.onResize);
        this.start();
    }

    unmount(): void {
        window.removeEventListener('resize', this.onResize);
        cancelAnimationFrame(this.frame);
        this.frame = 0;
        this.renderer?.dispose();
        this.renderer = null;
        this.canvas = null;
    }

    register(element: HTMLElement, model: BlobModel): () => void {
        const view: View = { element, model };
        this.views.add(view);
        return () => {
            this.views.delete(view);
            model.dispose();
        };
    }

    get viewCount(): number {
        return this.views.size;
    }

    private start(): void {
        if (this.frame === 0) {
            this.frame = requestAnimationFrame(this.render);
        }
    }

    private resize(): void {
        if (!this.renderer) {
            return;
        }
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        // updateStyle=false: the canvas is sized by CSS (fixed, full viewport).
        this.renderer.setSize(window.innerWidth, window.innerHeight, false);
    }

    private readonly render = (now: number): void => {
        this.frame = requestAnimationFrame(this.render);
        const renderer = this.renderer;
        if (!renderer || !this.canvas) {
            return;
        }

        const width = window.innerWidth;
        const height = window.innerHeight;
        const seconds = now / 1000;

        renderer.setScissorTest(false);
        renderer.setClearColor(0x000000, 0);
        renderer.clear();
        renderer.setScissorTest(true);

        for (const { element, model } of this.views) {
            const rect = element.getBoundingClientRect();
            const visible = rect.width > 0 && rect.height > 0
                && rect.bottom > 0 && rect.top < height
                && rect.right > 0 && rect.left < width;
            if (!visible) {
                continue;
            }

            // WebGL's origin is the bottom-left corner; DOM's is the top-left.
            const x = Math.floor(rect.left);
            const y = Math.floor(height - rect.bottom);
            const w = Math.floor(rect.width);
            const h = Math.floor(rect.height);

            renderer.setViewport(x, y, w, h);
            renderer.setScissor(x, y, w, h);
            this.clearColor.copy(model.background);
            renderer.setClearColor(this.clearColor, 1);
            renderer.clear();

            model.setAspect(w / h);
            model.animate(seconds);
            renderer.render(model.scene, model.camera);
        }
    };
}
