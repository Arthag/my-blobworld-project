// Mirrors App\Http\Resources\BlobResource and docs/architecture.md.
// Laravel is the source of truth; change both together.

export type BlobGender = 'male' | 'female';

export type ColorModel = 'unicolor' | 'gradient';

export type MeshModel = 'round';

export type MeshMaterialModel = 'smooth' | 'barky' | 'shiny';

/** Reasons a Blob cannot be moved (App\Services\Habitats\HabitatService::lockReason). */
export type BlobLockReason = 'released' | 'breeding' | 'offered' | 'nursery_not_adult';

/** Reasons a Blob cannot be released (App\Services\Habitats\BlobReleaseService::blockReason). */
export type BlobReleaseBlockReason = 'already_released' | 'breeding' | 'offered' | 'not_adult';

/** Reasons a Blob cannot be a breeding parent, gender aside (App\Services\Breeding\BreedingService::blockReason). */
export type BlobBreedBlockReason = 'released' | 'already_breeding' | 'not_adult' | 'not_in_box';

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
    /** Own name, or the default name for the gender in the player's language (decided by Laravel). */
    name: string;
    /** ISO 8601 timestamp in UTC (ends with "Z"). */
    birthday: string;
    gender: BlobGender;
    genes: BlobGenes;
    motherId: number | null;
    fatherId: number | null;
    growthStage: GrowthStage;
    /** Seconds since birth, from the server clock when the page was loaded. */
    ageSeconds: number;
    /** ISO 8601 UTC moment the Blob becomes an adult. */
    adultAt: string;
    /** ISO 8601 UTC moment the growth stage changes next, null for adults. */
    nextStageAt: string | null;
    /** Share of the adult size shown in the current stage (0.5, 0.75 or 1). */
    growthMultiplier: number;
    /** genes.size * growthMultiplier: the size to draw. */
    visualSize: number;
    /** Habitat the Blob is in, or null when it is in none. */
    habitatId: number | null;
    /** Position inside the habitat, null exactly when habitatId is null. */
    slot: number | null;
    /** Part of a running breeding session. */
    isBreeding: boolean;
    /** Has a live community offer: cannot be moved or released until it is withdrawn. */
    isOffered: boolean;
    /** Sessions the owner started with this Blob. Counted from breeding sessions by Laravel. */
    personalBreedCount: number;
    /** Sessions other players started with this Blob through a community offer. */
    communityBreedCount: number;
    totalBreedCount: number;
    /** Why the Blob cannot be moved right now. Decided by Laravel; the browser only displays it. */
    lockReason: BlobLockReason | null;
    /** Why the Blob cannot be released right now, or null when it can. Decided by Laravel. */
    releaseBlockReason: BlobReleaseBlockReason | null;
    /** Why the Blob cannot be a breeding parent right now (gender aside), or null. */
    breedBlockReason: BlobBreedBlockReason | null;
}

/** What the 3D renderer needs to draw a Blob. */
export type BlobAppearance = Pick<Blob, 'id' | 'name' | 'genes'> & Partial<Pick<Blob, 'growthMultiplier'>>;

/** Normal colors with the lights on, Gloom colors with the lights off. */
export type LightingMode = 'normal' | 'gloom';
