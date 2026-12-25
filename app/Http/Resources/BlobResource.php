<?php

namespace App\Http\Resources;

use App\Models\Blob;
use App\Services\Breeding\BreedingService;
use App\Services\Habitats\BlobReleaseService;
use App\Services\Habitats\HabitatService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The shape React receives for a Blob. Mirrored by `Blob` in resources/js/types/blob.ts:
 * change both together.
 *
 * Load `habitat` and use Blob::withBreedingState() when listing Blobs, to avoid one query per Blob.
 *
 * @mixin Blob
 */
class BlobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->displayName(),
            'birthday' => $this->birthday->toIso8601ZuluString(),
            'gender' => $this->gender->value,
            'genes' => $this->genes->toArray(),
            'motherId' => $this->mother_id,
            'fatherId' => $this->father_id,
            'growthStage' => $this->growthStage()->value,
            // Server clock (UTC): seconds since birth, the moment of adulthood, and the size to draw.
            'ageSeconds' => $this->ageInSeconds(),
            'adultAt' => $this->adultAt()->toIso8601ZuluString(),
            'nextStageAt' => $this->nextStageAt()?->toIso8601ZuluString(),
            'growthMultiplier' => $this->growthStage()->sizeMultiplier(),
            'visualSize' => $this->visualSize(),
            'habitatId' => $this->habitat_id,
            'slot' => $this->slot,
            'isBreeding' => $this->isBreeding(),
            // Has a live community offer (the Blob cannot be moved or released until it is withdrawn).
            'isOffered' => $this->isOffered(),
            // Breeding statistics, counted from breeding sessions (Blob::breedStats()).
            'personalBreedCount' => $this->breedStats()['personal'],
            'communityBreedCount' => $this->breedStats()['community'],
            'totalBreedCount' => $this->breedStats()['total'],
            // Why the Blob cannot be moved right now, or null. The server decides; React only shows it.
            'lockReason' => app(HabitatService::class)->lockReason($this->resource),
            // Why the Blob cannot be released right now, or null when it can.
            'releaseBlockReason' => app(BlobReleaseService::class)->blockReason($this->resource),
            // Why the Blob cannot be a breeding parent right now (gender aside), or null.
            'breedBlockReason' => app(BreedingService::class)->blockReason($this->resource),
        ];
    }
}
