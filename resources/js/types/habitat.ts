// Mirrors App\Http\Resources\HabitatResource. The Breeding Box is not a habitat.

export type HabitatType = 'blob_box' | 'nursery' | 'open_field';

export interface Habitat {
    id: number;
    type: HabitatType;
    /** 1-based number among the player's habitats of the same type. */
    position: number;
    capacity: number;
    occupied: number;
}
