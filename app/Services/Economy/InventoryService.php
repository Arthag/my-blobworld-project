<?php

namespace App\Services\Economy;

use App\Exceptions\InsufficientItemsException;
use App\Models\InventoryItem;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only place that changes what a player owns (docs/decisions.md 3.8). Identical items are one row
 * with a quantity. Both operations are single atomic statements, so concurrent requests cannot lose
 * an update, and the database refuses negative quantities as a backstop.
 */
class InventoryService
{
    public function quantity(User $user, Item $item): int
    {
        return (int) InventoryItem::query()
            ->where('user_id', $user->id)->where('item_id', $item->id)->value('quantity');
    }

    /** Adds items and returns the new quantity. */
    public function add(User $user, Item $item, int $quantity = 1): int
    {
        $this->positive($quantity);

        return (int) DB::selectOne(
            'INSERT INTO inventory_items (user_id, item_id, quantity, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (user_id, item_id)
             DO UPDATE SET quantity = inventory_items.quantity + EXCLUDED.quantity, updated_at = EXCLUDED.updated_at
             RETURNING quantity',
            [$user->id, $item->id, $quantity, now(), now()],
        )->quantity;
    }

    /**
     * Removes items and returns the new quantity.
     *
     * @throws InsufficientItemsException
     */
    public function remove(User $user, Item $item, int $quantity = 1): int
    {
        $this->positive($quantity);

        $changed = InventoryItem::query()
            ->where('user_id', $user->id)->where('item_id', $item->id)
            ->where('quantity', '>=', $quantity)
            ->update(['quantity' => DB::raw('quantity - '.$quantity), 'updated_at' => now()]);

        if ($changed === 0) {
            throw new InsufficientItemsException($item->key, $quantity);
        }

        return $this->quantity($user, $item);
    }

    /**
     * What the player owns (quantity above zero), ordered like the catalog.
     *
     * @return Collection<int, InventoryItem>
     */
    public function stacks(User $user): Collection
    {
        return InventoryItem::query()
            ->where('inventory_items.user_id', $user->id)->where('quantity', '>', 0)
            ->join('items', 'items.id', '=', 'inventory_items.item_id')
            ->orderBy('items.category')->orderBy('items.sort_order')
            ->select('inventory_items.*')
            ->with('item')->get();
    }

    private function positive(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('The quantity must be a positive whole number.');
        }
    }
}
