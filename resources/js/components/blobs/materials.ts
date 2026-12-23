import {
    CanvasTexture,
    Color,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    RepeatWrapping,
} from 'three';

import type { MeshMaterialModel } from '@/types/blob';

let barkTexture: CanvasTexture | null = null;

/** Procedural noise used as a bump map, so the barky surface needs no image asset. */
function getBarkTexture(): CanvasTexture {
    if (barkTexture) {
        return barkTexture;
    }

    const size = 256;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const context = canvas.getContext('2d');
    if (!context) {
        throw new Error('2D canvas context is not available.');
    }

    const image = context.createImageData(size, size);
    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            // Stretched noise gives a bark-like grain rather than uniform sand.
            const grain = Math.sin(x * 0.6 + Math.sin(y * 0.21) * 4) * 0.5 + 0.5;
            const noise = Math.random();
            const value = Math.floor((grain * 0.3 + noise * 0.7) * 255);
            const index = (y * size + x) * 4;
            image.data[index] = value;
            image.data[index + 1] = value;
            image.data[index + 2] = value;
            image.data[index + 3] = 255;
        }
    }
    context.putImageData(image, 0, 0);

    barkTexture = new CanvasTexture(canvas);
    barkTexture.wrapS = RepeatWrapping;
    barkTexture.wrapT = RepeatWrapping;
    barkTexture.repeat.set(3, 2);
    return barkTexture;
}

export type BodyMaterial = MeshStandardMaterial | MeshPhysicalMaterial;

export function createBodyMaterial(model: MeshMaterialModel): BodyMaterial {
    switch (model) {
        case 'smooth':
            return new MeshStandardMaterial({ roughness: 0.65, metalness: 0 });
        case 'barky':
            return new MeshStandardMaterial({
                roughness: 0.95,
                metalness: 0,
                bumpMap: getBarkTexture(),
                bumpScale: 2.5,
            });
        case 'shiny':
            return new MeshPhysicalMaterial({
                roughness: 0.12,
                metalness: 0,
                clearcoat: 1,
                clearcoatRoughness: 0.05,
                reflectivity: 0.8,
            });
    }
}

/** Sets the normal or Gloom look on a material. `glow` is 0 when the lights are on. */
export function applyBodyColor(material: BodyMaterial, color: Color, glow: number): void {
    material.color.copy(color);
    material.emissive.copy(glow > 0 ? color : new Color(0x000000));
    material.emissiveIntensity = glow;
}
