// Shapes mirror docs/architecture.md and docs/game-design.md.
// Laravel is the source of truth; keep these in sync with what controllers return.

export type BlobGender = 'male' | 'female';

export type ColorModel = 'unicolor' | 'gradient';

export type MeshModel = 'round';

export type MeshMaterialModel = 'smooth' | 'barky' | 'shiny';

export interface BlobGenes {
    colorModel: ColorModel;
    colors: string[];
    gloomColors: string[];
    meshModel: MeshModel;
    meshMaterialModel: MeshMaterialModel;
    /** Adult size multiplier, 0.5 - 2.0. */
    size: number;
}

export interface Blob {
    id: number;
    name: string;
    /** ISO timestamp. */
    birthday: string;
    gender: BlobGender;
    genes: BlobGenes;
    motherId: number | null;
    fatherId: number | null;
}

/** Normal colors with the lights on, Gloom colors with the lights off. */
export type LightingMode = 'normal' | 'gloom';
