<?php

namespace App\Http\Resources;

use App\Services\Shop\ShopOffer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Mirrored by `ShopProduct` in resources/js/types/shop.ts. Names and descriptions come from
 * lang/{locale}/shop.php, keyed by the product key.
 *
 * @mixin ShopOffer
 */
class ShopOfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'name' => __("shop.products.{$this->key}.name"),
            'description' => __("shop.products.{$this->key}.description"),
            'price' => $this->price,
            'purchased' => $this->purchased,
            'limit' => $this->limit,
            'remaining' => $this->limit - $this->purchased,
            'canPurchase' => $this->canPurchase(),
            'blockReason' => $this->blockReason(),
            'details' => $this->details,
        ];
    }
}
