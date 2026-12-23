<?php

namespace App\Services\Shop;

/** The state of one product for one player. */
final readonly class ShopOffer
{
    /**
     * @param  int|null  $price  Price of the next purchase, null when the limit is reached.
     * @param  int  $purchased  How many the player has bought so far (the number the client must send back).
     * @param  array<string, mixed>  $details  Product specific facts for the UI.
     */
    public function __construct(
        public string $key,
        public ?int $price,
        public int $purchased,
        public int $limit,
        public bool $limitReached,
        public bool $canAfford,
        public array $details = [],
    ) {}

    public function canPurchase(): bool
    {
        return ! $this->limitReached && $this->canAfford;
    }

    /** @return 'limit_reached'|'not_enough_coins'|null */
    public function blockReason(): ?string
    {
        return match (true) {
            $this->limitReached => 'limit_reached',
            ! $this->canAfford => 'not_enough_coins',
            default => null,
        };
    }
}
