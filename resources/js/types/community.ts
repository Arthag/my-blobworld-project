// Mirrors App\Http\Resources\CommunityOfferResource and the props of CommunityController::index.
// Laravel is the source of truth; change both together.

import type { Blob, BlobGender } from './blob';

export interface CommunityOffer {
    id: number;
    /** Coins the breeder pays the owner when the breeding starts. */
    fee: number;
    createdAt: string;
    /** The owner's public display name (never an email). */
    ownerName: string;
    blob: Blob;
    /** False while a session holds the Blob. */
    available: boolean;
    /** ISO 8601 UTC. When a community session frees the Blob; null when free or held until its owner collects. */
    availableAt: string | null;
}

export interface CommunityFilters {
    gender: BlobGender | '';
    owner: string;
    minCommunity: number | '';
}

export interface CommunityLimits {
    maxOffers: number;
    feeMin: number;
    feeMax: number;
}
