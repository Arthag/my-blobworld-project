// Mirrors App\Http\Resources\BreedingSessionResource. Laravel is the source of truth.

import type { Blob, BlobGender, BlobGenes } from './blob';

export interface BreedingOffspring {
    gender: BlobGender;
    /** Default name for the gender in the player's language. */
    name: string;
    genes: BlobGenes;
    /** The session's end time: the offspring's birthday. */
    birthday: string;
    /** Growth multiplier of the newborn right now (a late collection can make it a juvenile). */
    growthMultiplier: number;
}

export interface BreedingSession {
    id: number;
    status: 'active' | 'collected' | 'cancelled';
    /** ISO 8601 UTC. */
    startedAt: string;
    endsAt: string;
    /** From the server clock when the page was loaded. */
    secondsRemaining: number;
    /** The timer has finished and the offspring can be collected. */
    ready: boolean;
    /** Set when the session used a community offer. */
    community: { ownerName: string; fee: number } | null;
    mother: Blob;
    father: Blob;
    /** Null until the timer has finished: the appearance stays hidden. */
    offspring: BreedingOffspring | null;
}
