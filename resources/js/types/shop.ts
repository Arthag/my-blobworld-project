// Mirrors App\Http\Resources\ShopOfferResource. Laravel is the source of truth.

export type ShopBlockReason = 'limit_reached' | 'not_enough_coins';

export interface ShopProduct {
    /** Stable identifier, also used in the purchase URL. */
    key: string;
    /** Already translated by Laravel. */
    name: string;
    description: string;
    /** Price of the next purchase, null when the limit is reached. */
    price: number | null;
    /** How many the player has bought. Sent back with the purchase so stale requests are refused. */
    purchased: number;
    limit: number;
    remaining: number;
    canPurchase: boolean;
    blockReason: ShopBlockReason | null;
    /** Product specific facts. For "blob_box": owned, starter and prices. */
    details: { owned?: number; starter?: number; prices?: number[] } & Record<string, unknown>;
}
