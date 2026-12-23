<?php

namespace Tests\Feature;

use App\Enums\CoinReason;
use App\Enums\FruitType;
use App\Exceptions\InsufficientItemsException;
use App\Models\InventoryItem;
use App\Models\Item;
use App\Models\User;
use App\Services\Economy\CoinService;
use App\Services\Economy\InventoryService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use InvalidArgumentException;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inventory = app(InventoryService::class);
    }

    public function test_the_fruit_catalog_matches_the_items_table(): void
    {
        foreach (FruitType::cases() as $fruit) {
            $item = Item::forFruit($fruit);
            $this->assertSame('fruit', $item->category->value);
            // Every fruit has an English and a German name and description.
            foreach (['en', 'de'] as $locale) {
                app()->setLocale($locale);
                $this->assertNotSame("items.{$item->key}.name", $item->name());
                $this->assertNotSame("items.{$item->key}.description", $item->description());
            }
        }
        $this->assertSame(count(FruitType::cases()), Item::count());
    }

    public function test_adding_an_item_creates_a_stack(): void
    {
        $user = User::factory()->create();
        $item = Item::forFruit(FruitType::BlueMoon);

        $this->assertSame(0, $this->inventory->quantity($user, $item));
        $this->assertSame(1, $this->inventory->add($user, $item));
        $this->assertSame(1, $this->inventory->quantity($user, $item));
    }

    public function test_adding_again_increases_the_same_stack(): void
    {
        $user = User::factory()->create();
        $item = Item::forFruit(FruitType::Rainbow);

        $this->inventory->add($user, $item);
        $this->assertSame(4, $this->inventory->add($user, $item, 3));

        $this->assertSame(1, InventoryItem::where('user_id', $user->id)->count());
    }

    public function test_removing_decreases_the_quantity(): void
    {
        $user = User::factory()->create();
        $item = Item::forFruit(FruitType::Black);
        $this->inventory->add($user, $item, 3);

        $this->assertSame(2, $this->inventory->remove($user, $item));
        $this->assertSame(0, $this->inventory->remove($user, $item, 2));
    }

    public function test_quantities_cannot_become_negative(): void
    {
        $user = User::factory()->create();
        $item = Item::forFruit(FruitType::Bright);
        $this->inventory->add($user, $item, 2);

        try {
            $this->inventory->remove($user, $item, 3);
            $this->fail('Expected InsufficientItemsException');
        } catch (InsufficientItemsException $exception) {
            $this->assertSame('fruit_bright', $exception->itemKey);
        }
        $this->assertSame(2, $this->inventory->quantity($user, $item));

        // An item the player never had.
        $this->expectException(InsufficientItemsException::class);
        $this->inventory->remove($user, Item::forFruit(FruitType::Black));
    }

    public function test_quantities_must_be_positive(): void
    {
        $user = User::factory()->create();
        $item = Item::forFruit(FruitType::Bright);

        $this->expectException(InvalidArgumentException::class);
        $this->inventory->add($user, $item, 0);
    }

    public function test_the_database_refuses_negative_quantities(): void
    {
        $user = User::factory()->create();
        $item = Item::forFruit(FruitType::Bright);
        $this->inventory->add($user, $item);

        $this->expectException(QueryException::class);
        InventoryItem::query()->where('user_id', $user->id)->update(['quantity' => -1]);
    }

    public function test_inventories_are_per_player(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $item = Item::forFruit(FruitType::BlueMoon);
        $this->inventory->add($a, $item, 2);

        $this->assertSame(0, $this->inventory->quantity($b, $item));
    }

    public function test_stacks_lists_owned_items_in_catalog_order_without_empty_stacks(): void
    {
        $user = User::factory()->create();
        $this->inventory->add($user, Item::forFruit(FruitType::Bright), 1);
        $this->inventory->add($user, Item::forFruit(FruitType::BlueMoon), 2);
        $this->inventory->add($user, Item::forFruit(FruitType::Black), 1);
        $this->inventory->remove($user, Item::forFruit(FruitType::Black));

        $stacks = $this->inventory->stacks($user);

        $this->assertSame(['fruit_blue_moon', 'fruit_bright'], $stacks->map(fn ($stack) => $stack->item->key)->all());
        $this->assertSame([2, 1], $stacks->pluck('quantity')->all());
    }

    public function test_the_inventory_page_shows_localized_items_and_the_empty_state(): void
    {
        $user = User::factory()->create(['locale' => 'de']);

        $this->actingAs($user)->get('/inventory')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Inventory/Index')->has('items', 0));

        $this->inventory->add($user, Item::forFruit(FruitType::BlueMoon), 2);

        $this->actingAs($user)->get('/inventory')->assertInertia(fn (Assert $page) => $page
            ->has('items', 1)
            ->where('items.0.key', 'fruit_blue_moon')
            ->where('items.0.name', 'Blaumondfrucht')
            ->where('items.0.quantity', 2)
            ->where('items.0.imageUrl', null)
            ->where('items.0.color', '#3b5bdb')
            ->has('items.0.description'));
    }

    public function test_guests_cannot_open_the_inventory(): void
    {
        $this->get('/inventory')->assertRedirect('/login');
    }

    public function test_the_coin_balance_is_shared_with_every_page(): void
    {
        $user = User::factory()->create();
        app(CoinService::class)->credit($user, 7, CoinReason::BreedingReward);

        $this->actingAs($user)->get('/inventory')->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.coins', 7));
    }
}
