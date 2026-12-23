// Mirrors App\Http\Resources\InventoryItemResource. Laravel is the source of truth.

export type ItemCategory = 'fruit';

export interface InventoryItem {
    /** Stable identifier, e.g. "fruit_blue_moon". */
    key: string;
    category: ItemCategory;
    /** Already translated by Laravel. */
    name: string;
    description: string;
    /** Item image, or null until images exist. */
    imageUrl: string | null;
    /** Placeholder color used when there is no image. */
    color: string;
    quantity: number;
}
