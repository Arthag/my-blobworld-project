<?php

namespace App\Http\Resources;

use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrored by `InventoryItem` in resources/js/types/inventory.ts. Needs the `item` relation loaded.
 *
 * @mixin InventoryItem
 */
class InventoryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->item->key,
            'category' => $this->item->category->value,
            'name' => $this->item->name(),
            'description' => $this->item->description(),
            // No images yet: the browser draws a colored placeholder.
            'imageUrl' => null,
            'color' => $this->item->color(),
            'quantity' => $this->quantity,
        ];
    }
}
