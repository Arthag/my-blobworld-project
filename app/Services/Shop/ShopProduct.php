<?php

namespace App\Services\Shop;

use App\Enums\CoinReason;
use App\Models\User;

/**
 * Something the shop sells. To add a product (for example fruits later): implement this interface,
 * add its translations to lang/{locale}/shop.php and register it in ShopService::products().
 */
interface ShopProduct
{
    /** Stable identifier used in URLs, translations and configuration. */
    public function key(): string;

    /** What the player sees and can do right now. */
    public function offer(User $user): ShopOffer;

    /** The ledger reason of the purchase. */
    public function coinReason(): CoinReason;

    /** Delivers the product. Called inside the purchase transaction, after the coins were taken. */
    public function fulfil(User $user): void;
}
