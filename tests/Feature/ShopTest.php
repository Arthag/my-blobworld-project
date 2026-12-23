<?php

namespace Tests\Feature;

use App\Enums\CoinReason;
use App\Enums\HabitatType;
use App\Exceptions\ShopException;
use App\Models\Blob;
use App\Models\CoinTransaction;
use App\Models\Habitat;
use App\Models\User;
use App\Services\Economy\CoinService;
use App\Services\Habitats\HabitatService;
use App\Services\Players\StarterSetup;
use App\Services\Shop\ShopService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private function player(string $locale = 'en', int $coins = 0): User
    {
        $user = User::factory()->create(['locale' => $locale]);
        app(StarterSetup::class)->createFor($user);
        if ($coins > 0) {
            app(CoinService::class)->credit($user, $coins, CoinReason::AchievementReward);
        }

        return $user;
    }

    private function boxes(User $user): int
    {
        return $user->habitats()->where('type', HabitatType::BlobBox)->count();
    }

    private function buy(User $user, int $purchased)
    {
        return $this->actingAs($user)->post('/shop/blob_box/purchase', ['purchased' => $purchased]);
    }

    private function coins(User $user): int
    {
        return app(CoinService::class)->balance($user);
    }

    public function test_players_start_with_three_boxes_and_none_bought(): void
    {
        $user = $this->player();

        $this->assertSame(3, $this->boxes($user));
        $this->actingAs($user)->get('/shop')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Shop/Index')
            ->has('products', 1)
            ->where('products.0.key', 'blob_box')
            ->where('products.0.price', 50)
            ->where('products.0.purchased', 0)
            ->where('products.0.limit', 3)
            ->where('products.0.remaining', 3)
            ->where('products.0.details.owned', 3)
            ->where('products.0.details.prices', [50, 100, 200])
            ->where('products.0.blockReason', 'not_enough_coins')
            ->where('products.0.canPurchase', false));
    }

    public function test_the_fourth_box_costs_50_coins(): void
    {
        $user = $this->player(coins: 50);

        $this->buy($user, 0)->assertSessionHasNoErrors()->assertSessionHas('purchased.product', 'Extra Blob Box');

        $this->assertSame(4, $this->boxes($user));
        $this->assertSame(0, $this->coins($user));
        $new = $user->habitats()->where('type', HabitatType::BlobBox)->where('position', 4)->sole();
        $this->assertSame(1, $new->capacity);
    }

    public function test_the_fifth_box_costs_100_coins_and_the_sixth_200(): void
    {
        $user = $this->player(coins: 400);

        $this->buy($user, 0)->assertSessionHasNoErrors();
        $this->assertSame(350, $this->coins($user));

        $this->buy($user, 1)->assertSessionHasNoErrors();
        $this->assertSame(250, $this->coins($user));
        $this->assertSame(5, $this->boxes($user));

        $this->buy($user, 2)->assertSessionHasNoErrors();
        $this->assertSame(50, $this->coins($user));
        $this->assertSame(6, $this->boxes($user));
        $this->assertSame([4, 5, 6], $user->habitats()->where('type', HabitatType::BlobBox)->where('position', '>', 3)->orderBy('position')->pluck('position')->all());
    }

    public function test_the_ledger_records_each_purchase(): void
    {
        $user = $this->player(coins: 350);
        foreach ([0, 1, 2] as $purchased) {
            $this->buy($user, $purchased)->assertSessionHasNoErrors();
        }

        $purchases = CoinTransaction::where('user_id', $user->id)->where('reason', CoinReason::BoxPurchase)->orderBy('id')->get();
        $this->assertSame([-50, -100, -200], $purchases->pluck('amount')->all());
        $this->assertSame([300, 200, 0], $purchases->pluck('balance_after')->all());
    }

    public function test_insufficient_coins_reject_the_purchase_and_change_nothing(): void
    {
        $user = $this->player(coins: 49);

        $this->buy($user, 0)->assertSessionHasErrors(['purchase' => 'You do not have enough coins.']);

        $this->assertSame(3, $this->boxes($user));
        $this->assertSame(49, $this->coins($user));
        $this->assertSame(0, CoinTransaction::where('reason', CoinReason::BoxPurchase)->count());
    }

    public function test_the_price_depends_on_the_boxes_already_bought(): void
    {
        $user = $this->player(coins: 120);
        $this->buy($user, 0)->assertSessionHasNoErrors(); // 70 coins left, the next box costs 100

        $this->buy($user, 1)->assertSessionHasErrors('purchase');

        $this->assertSame(4, $this->boxes($user));
        $this->assertSame(70, $this->coins($user));
    }

    public function test_no_purchase_beyond_three_extra_boxes(): void
    {
        $user = $this->player(coins: 1000);
        foreach ([0, 1, 2] as $purchased) {
            $this->buy($user, $purchased);
        }
        $this->assertSame(6, $this->boxes($user));
        $coins = $this->coins($user);

        $this->buy($user, 3)->assertSessionHasErrors(['purchase' => 'You have bought all available Blob Boxes.']);

        $this->assertSame(6, $this->boxes($user));
        $this->assertSame($coins, $this->coins($user));
        $this->actingAs($user)->get('/shop')->assertInertia(fn (Assert $page) => $page
            ->where('products.0.price', null)->where('products.0.remaining', 0)
            ->where('products.0.blockReason', 'limit_reached')->where('products.0.canPurchase', false));
    }

    public function test_the_limit_is_configurable(): void
    {
        config(['blobworld.shop.blob_box.max_purchases' => 1]);
        $user = $this->player(coins: 1000);

        $this->buy($user, 0)->assertSessionHasNoErrors();
        $this->buy($user, 1)->assertSessionHasErrors('purchase');
        $this->assertSame(4, $this->boxes($user));

        config(['blobworld.shop.blob_box.max_purchases' => 5]);
        $this->buy($user, 1)->assertSessionHasNoErrors();
        $this->buy($user, 2)->assertSessionHasNoErrors();
        // Beyond the price list the last price (200) is used.
        $this->assertSame(1000 - 50 - 100 - 200, $this->coins($user));
    }

    public function test_the_starter_boxes_are_preserved(): void
    {
        $user = $this->player(coins: 50);
        $starter = $user->habitats()->where('type', HabitatType::BlobBox)->orderBy('position')->pluck('id', 'position')->all();

        $this->buy($user, 0);

        foreach ($starter as $position => $id) {
            $this->assertSame($id, $user->habitats()->where('type', HabitatType::BlobBox)->where('position', $position)->value('id'));
        }
        $this->assertSame(1, $user->habitats()->where('type', HabitatType::Nursery)->count());
        $this->assertSame(1, $user->habitats()->where('type', HabitatType::OpenField)->count());
    }

    public function test_a_repeated_request_cannot_buy_twice(): void
    {
        $user = $this->player(coins: 500);

        $this->buy($user, 0)->assertSessionHasNoErrors();
        // The same request again (double click, retry): the client still believes 0 boxes were bought.
        $this->buy($user, 0)->assertSessionHasErrors(['purchase' => 'The shop changed since you opened this page. Please check the new price and try again.']);
        $this->buy($user, 0)->assertSessionHasErrors('purchase');

        $this->assertSame(4, $this->boxes($user));
        $this->assertSame(450, $this->coins($user));
        $this->assertSame(1, CoinTransaction::where('reason', CoinReason::BoxPurchase)->count());
    }

    public function test_competing_requests_with_the_same_view_buy_only_once(): void
    {
        // Two requests that both loaded the page with 0 boxes bought, handled one after the other.
        // The service takes the player's row lock first, so concurrent requests are serialized the
        // same way and the second one sees the changed state and is refused.
        $user = $this->player(coins: 500);
        $shop = app(ShopService::class);

        $shop->purchase($user, 'blob_box', 0);
        try {
            $shop->purchase($user, 'blob_box', 0);
            $this->fail('Expected a stale purchase to be refused');
        } catch (ShopException $exception) {
            $this->assertSame(ShopException::STALE, $exception->reason);
        }

        $this->assertSame(4, $this->boxes($user));
        $this->assertSame(450, $this->coins($user));
    }

    public function test_the_database_refuses_two_boxes_with_the_same_position(): void
    {
        $user = $this->player();

        $this->expectException(QueryException::class);
        Habitat::query()->create(['user_id' => $user->id, 'type' => HabitatType::BlobBox, 'capacity' => 1, 'position' => 3]);
    }

    public function test_a_failing_box_creation_rolls_the_payment_back(): void
    {
        $user = $this->player(coins: 50);
        $this->app->bind(HabitatService::class, fn () => new class extends HabitatService
        {
            public function addBlobBox(User $user): Habitat
            {
                throw new \RuntimeException('cannot create box');
            }
        });

        try {
            app(ShopService::class)->purchase($user, 'blob_box', 0);
            $this->fail('Expected the purchase to fail');
        } catch (\RuntimeException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(3, $this->boxes($user));
        $this->assertSame(50, $this->coins($user));
        $this->assertSame(0, CoinTransaction::where('reason', CoinReason::BoxPurchase)->count());
    }

    public function test_a_bought_box_can_hold_a_blob_and_appears_on_the_boxes_page(): void
    {
        $user = $this->player(coins: 50);
        $this->buy($user, 0);
        $blob = Blob::factory()->for($user, 'owner')->create();
        $box = $user->habitats()->where('type', HabitatType::BlobBox)->where('position', 4)->sole();

        app(HabitatService::class)->move($blob, $box);

        $this->assertSame($box->id, $blob->fresh()->habitat_id);
        $this->actingAs($user)->get('/boxes')->assertInertia(fn (Assert $page) => $page
            ->has('habitats', 6)->has('blobs', 1));
    }

    public function test_the_endpoint_validates_input_and_requires_login(): void
    {
        $user = $this->player(coins: 500);

        $this->get('/shop')->assertRedirect('/login');
        $this->post('/shop/blob_box/purchase', ['purchased' => 0])->assertRedirect('/login');
        $this->actingAs($user)->post('/shop/blob_box/purchase', [])->assertSessionHasErrors('purchased');
        $this->actingAs($user)->post('/shop/fruit/purchase', ['purchased' => 0])->assertNotFound();
        $this->assertSame(3, $this->boxes($user));
    }

    public function test_the_shop_is_localized(): void
    {
        $user = $this->player('de');

        $this->actingAs($user)->get('/shop')->assertInertia(fn (Assert $page) => $page
            ->where('products.0.name', 'Zusätzliche Blob-Box')
            ->where('translations', fn ($t) => $t['nav.shop'] === 'Shop' && $t['nav.achievements'] === 'Erfolge'));
        $this->buy($user, 0)->assertSessionHasErrors(['purchase' => 'Du hast nicht genug Münzen.']);
    }
}
