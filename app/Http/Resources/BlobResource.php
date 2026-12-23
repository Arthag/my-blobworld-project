<?php

namespace App\Http\Resources;

use App\Models\Blob;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The shape React receives for a Blob. Mirrored by `Blob` in resources/js/types/blob.ts:
 * change both together.
 *
 * @mixin Blob
 */
class BlobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'birthday' => $this->birthday->toIso8601ZuluString(),
            'gender' => $this->gender->value,
            'genes' => $this->genes->toArray(),
            'motherId' => $this->mother_id,
            'fatherId' => $this->father_id,
            'growthStage' => $this->growthStage()->value,
            'habitatId' => $this->habitat_id,
            'slot' => $this->slot,
        ];
    }
}
