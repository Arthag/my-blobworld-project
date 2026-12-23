import { Head } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';

import { BlobRenderProvider, BlobViewer, useBlobRenderSystem, type RenderStats } from '@/components/blobs';
import { generateBlobs, sampleBlobs } from '@/prototype/sampleBlobs';
import type { Blob, LightingMode, MeshMaterialModel } from '@/types/blob';

const MATERIALS: MeshMaterialModel[] = ['smooth', 'barky', 'shiny'];
const COUNTS = [8, 30, 60] as const;
type Count = (typeof COUNTS)[number];

/** Live numbers from the shared renderer, to check the 20-30 Blob target. */
function RenderStatsReadout() {
    const system = useBlobRenderSystem();
    const [stats, setStats] = useState<RenderStats>(() => system.getStats());

    useEffect(() => {
        const timer = window.setInterval(() => setStats(system.getStats()), 500);
        return () => window.clearInterval(timer);
    }, [system]);

    return (
        <p data-testid="render-stats" className="font-mono text-xs text-stone-500">
            views {stats.views} · drawn {stats.drawn} · {stats.fps} fps · JS {stats.frameMs} ms/frame · {stats.drawCalls} draw calls · {stats.triangles} triangles
        </p>
    );
}

function ColorField({ label, value, onChange }: { label: string; value: string; onChange: (value: string) => void }) {
    return (
        <label className="flex items-center justify-between gap-3 text-sm">
            {label}
            <input
                type="color"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="h-8 w-14 cursor-pointer rounded border border-stone-300"
            />
        </label>
    );
}

export default function Blobs() {
    const [lighting, setLighting] = useState<LightingMode>('normal');
    const [count, setCount] = useState<Count>(8);
    const [inspected, setInspected] = useState<Blob>(sampleBlobs[0] as Blob);
    const generated = useMemo(() => generateBlobs(60), []);
    const gallery = count === 8 ? sampleBlobs : generated.slice(0, count);

    const updateGenes = (changes: Partial<Blob['genes']>) =>
        setInspected((blob) => ({ ...blob, genes: { ...blob.genes, ...changes } }));

    return (
        <BlobRenderProvider>
            <Head title="Blob prototype" />
            <div className="fixed inset-0 -z-10 bg-amber-50" />
            <main className="relative z-10 mx-auto max-w-6xl space-y-8 p-6 text-stone-800">
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-3xl font-bold">Blob prototype</h1>
                        <p className="text-sm text-stone-500">
                            Milestone 2. Hard-coded data, one shared WebGL renderer.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <button
                            type="button"
                            onClick={() => setLighting(lighting === 'normal' ? 'gloom' : 'normal')}
                            className="rounded-full bg-stone-800 px-4 py-2 text-sm font-medium text-white"
                        >
                            Lights: {lighting === 'normal' ? 'on' : 'off (Gloom)'}
                        </button>
                        <select
                            aria-label="Number of Blobs"
                            value={count}
                            onChange={(event) => setCount(Number(event.target.value) as Count)}
                            className="rounded-full border border-stone-400 bg-white px-4 py-2 text-sm font-medium"
                        >
                            {COUNTS.map((option) => (
                                <option key={option} value={option}>{option} Blobs</option>
                            ))}
                        </select>
                    </div>
                </header>

                <section className="grid gap-6 rounded-2xl border border-amber-200 p-4 md:grid-cols-[1fr_16rem]">
                    <BlobViewer blob={inspected} lighting={lighting} className="h-80 rounded-xl" />
                    <div className="space-y-4">
                        <h2 className="text-lg font-semibold">Inspector</h2>
                        <ColorField
                            label="Color"
                            value={inspected.genes.colors[0] ?? '#ffffff'}
                            onChange={(color) => updateGenes({ colors: [color] })}
                        />
                        <ColorField
                            label="Gloom color"
                            value={inspected.genes.gloomColors[0] ?? '#ffffff'}
                            onChange={(color) => updateGenes({ gloomColors: [color] })}
                        />
                        <label className="block text-sm">
                            Material
                            <select
                                value={inspected.genes.meshMaterialModel}
                                onChange={(event) =>
                                    updateGenes({ meshMaterialModel: event.target.value as MeshMaterialModel })
                                }
                                className="mt-1 block w-full rounded border border-stone-300 bg-white p-2"
                            >
                                {MATERIALS.map((material) => (
                                    <option key={material} value={material}>{material}</option>
                                ))}
                            </select>
                        </label>
                        <label className="block text-sm">
                            Size: {inspected.genes.size.toFixed(2)}
                            <input
                                type="range"
                                min={0.5}
                                max={2}
                                step={0.05}
                                value={inspected.genes.size}
                                onChange={(event) => updateGenes({ size: Number(event.target.value) })}
                                className="mt-1 block w-full"
                            />
                        </label>
                    </div>
                </section>

                <section>
                    <h2 className="mb-3 text-lg font-semibold">
                        Gallery ({gallery.length} Blobs, 1 WebGL canvas)
                    </h2>
                    <RenderStatsReadout />
                    <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                        {gallery.map((blob) => (
                            <li key={blob.id} className="rounded-xl border border-amber-200 p-2">
                                <BlobViewer blob={blob} lighting={lighting} className="h-40 rounded-lg" />
                                <p className="mt-2 text-center text-sm font-medium">{blob.name}</p>
                                <p className="text-center text-xs text-stone-500">
                                    {blob.genes.meshMaterialModel} · size {blob.genes.size.toFixed(1)}
                                </p>
                            </li>
                        ))}
                    </ul>
                </section>
            </main>
        </BlobRenderProvider>
    );
}
