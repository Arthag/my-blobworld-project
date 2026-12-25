<?php

namespace App\Http\Resources;

use App\Models\BreedingOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A breeding offer for the community list and the owner's own list. Mirrored by `CommunityOffer` in
 * resources/js/types/community.ts. Only the owner's public display name is sent, never an email.
 * Needs `owner`, `blob` (with `habitat` and the Blob::withBreedingState() columns) and the `availability`
 * attribute set by BreedingOfferService.
 *
 * @mixin BreedingOffer
 */
class CommunityOfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $availability = $this->getAttribute('availability');

        return [
            'id' => $this->id,
            'fee' => $this->fee,
            'createdAt' => $this->created_at->toIso8601ZuluString(),
            'ownerName' => $this->owner->name,
            'blob' => new BlobResource($this->blob),
            'available' => $availability['available'],
            // Set while another player's session holds the Blob; null when free or held until its owner collects.
            'availableAt' => $availability['availableAt']?->toIso8601ZuluString(),
        ];
    }
}
