// Mirrors App\Http\Resources\BlobResource and docs/architecture.md.
// Laravel is the source of truth; change both together.

export type BlobGender = 'male' | 'female';

export type ColorModel = 'unicolor' | 'gradient';

export type MeshModel = 'round';

export type MeshMaterialModel = 'smooth' | 'barky' | 'shiny';

/** Derived by Laravel from the birthday, never stored. */
export type GrowthStage = 'baby' | 'juvenile' | 'adult';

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
    /** ISO 8601 timestamp in UTC (ends with "Z"). */
    birthday: string;
    gender: BlobGender;
    genes: BlobGenes;
    motherId: number | null;
    fatherId: number | null;
    growthStage: GrowthStage;
    /** Habitat the Blob is in, or null when it is in none. */
    habitatId: number | null;
    /** Position inside the habitat, null exactly when habitatId is null. */
    slot: number | null;
}

/** What the 3D renderer needs to draw a Blob. */
export type BlobAppearance = Pick<Blob, 'id' | 'name' | 'genes'>;

/** Normal colors with the lights on, Gloom colors with the lights off. */
export type LightingMode = 'normal' | 'gloom';
