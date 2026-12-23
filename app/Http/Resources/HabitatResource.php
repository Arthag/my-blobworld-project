<?php

namespace App\Http\Resources;

use App\Models\Habitat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrored by `Habitat` in resources/js/types/habitat.ts. Needs `blobs_count` (withCount).
 *
 * @mixin Habitat
 */
class HabitatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'position' => $this->position,
            'capacity' => $this->capacity,
            'occupied' => $this->blobs_count ?? 0,
        ];
    }
}
