// Hard-coded Blobs for the Milestone 2 prototype only. Real Blobs come from Laravel (Milestone 3).

import { Color } from 'three';

import type { Blob, BlobGender, MeshMaterialModel } from '@/types/blob';

function sample(
    id: number,
    name: string,
    gender: BlobGender,
    color: string,
    gloomColor: string,
    meshMaterialModel: MeshMaterialModel,
    size: number,
): Blob {
    return {
        id,
        name,
        birthday: '2026-01-01T00:00:00Z',
        gender,
        genes: {
            colorModel: 'unicolor',
            colors: [color],
            gloomColors: [gloomColor],
            meshModel: 'round',
            meshMaterialModel,
            size,
        },
        growthStage: 'adult',
        ageSeconds: 0,
        adultAt: '2026-01-04T00:00:00Z',
        nextStageAt: null,
        growthMultiplier: 1,
        visualSize: size,
        habitatId: null,
        slot: null,
        isBreeding: false,
        isOffered: false,
        personalBreedCount: 0,
        communityBreedCount: 0,
        totalBreedCount: 0,
        lockReason: null,
        releaseBlockReason: null,
        breedBlockReason: null,
        motherId: null,
        fatherId: null,
    };
}

export const sampleBlobs: Blob[] = [
    sample(1, 'Bluppy', 'female', '#4488ff', '#00ffff', 'smooth', 1.0),
    sample(2, 'Rosa', 'female', '#ff7aa8', '#ff00cc', 'shiny', 1.3),
    sample(3, 'Moss', 'male', '#6fae4f', '#b6ff3c', 'barky', 1.6),
    sample(4, 'Sunny', 'male', '#ffcc33', '#fff35c', 'smooth', 0.7),
    sample(5, 'Plum', 'female', '#8e5bd1', '#c07bff', 'shiny', 1.9),
    sample(6, 'Ember', 'male', '#e8643c', '#ff9a1f', 'barky', 1.1),
    sample(7, 'Pebble', 'female', '#9aa5b1', '#7dd3fc', 'barky', 0.5),
    sample(8, 'Minty', 'male', '#5fd3b0', '#3dffa8', 'shiny', 1.4),
];

function hslHex(hueDegrees: number, saturation: number, lightness: number): string {
    return `#${new Color().setHSL(hueDegrees / 360, saturation, lightness).getHexString()}`;
}

const materials: MeshMaterialModel[] = ['smooth', 'barky', 'shiny'];

/** Deterministic pseudo-random Blobs, used to check the shared renderer with many viewers. */
export function generateBlobs(count: number): Blob[] {
    return Array.from({ length: count }, (_, index) => {
        const hue = (index * 47) % 360;
        const gloomHue = (hue + 150) % 360;
        return sample(
            100 + index,
            `Blob ${index + 1}`,
            index % 2 === 0 ? 'female' : 'male',
            hslHex(hue, 0.7, 0.58),
            hslHex(gloomHue, 1, 0.6),
            materials[index % materials.length] ?? 'smooth',
            0.5 + ((index * 37) % 16) / 10,
        );
    });
}
