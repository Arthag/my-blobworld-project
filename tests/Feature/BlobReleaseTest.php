<?php

namespace Tests\Feature;

use App\Enums\HabitatType;
use App\Exceptions\BlobReleaseException;
use App\Exceptions\InsufficientItemsException;
use App\Models\Blob;
use App\Models\BreedingSession;
use App\Models\Habitat;
use App\Models\InventoryItem;
use App\Models\Item;
use App\Models\User;
use App\Services\Economy\InventoryService;
use App\Services\Genetics\RandomSource;
use App\Services\Habitats\BlobReleaseService;
use App\Services\Habitats\HabitatService;
use App\Services\Players\StarterSetup;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SequenceRandomSource;
use Tests\Support\SessionData;
use Tests\TestCase;

class BlobReleaseTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = CarbonImmutable::parse('2026-06-10 12:00:00', 'UTC');
        $this->travelTo($this->now);
    }

    private function player(string $locale = 'en'): User
    {
        $user = User::factory()->create(['locale' => $locale]);
        app(StarterSetup::class)->createFor($user);

        return $user;
    }

    private function habitatOf(User $user, HabitatType $type, int $position = 1): Habitat
    {
        return $user->habitats()->where('type', $type)->where('position', $position)->firstOrFail();
    }

    /** A Blob of the given age in the player's Open Field. */
    private function blobAged(User $user, string $age, int $slot = 0, array $attributes = []): Blob
    {
        return Blob::factory()->for($user, 'owner')->create([
            'birthday' => $this->now->sub(new \DateInterval($age)),
            'habitat_id' => $this->habitatOf($user, HabitatType::OpenField)->id,
            'slot' => $slot,
        ] + $attributes);
    }

    /** Fixes the fruit: the next random draw is $draw (0.0 = Blue Moon, 0.3 = Rainbow, 0.6 = Black, 0.9 = Bright). */
    private function drawFruit(float ...$draws): void
    {
        $this->app->instance(RandomSource::class, new SequenceRandomSource($draws));
    }

    private function fruits(User $user): array
    {
        return app(InventoryService::class)->stacks($user)
            ->mapWithKeys(fn ($stack) => [$stack->item->key => $stack->quantity])->all();
    }

    public function test_an_adult_can_be_released_and_receives_the_drawn_fruit(): void
    {
        $user = $this->player();
        $blob = $this->blobAged($user, 'P3D', 4);
        $this->drawFruit(0.3);

        $this->actingAs($user)->from('/field')->post("/blobs/{$blob->id}/release")
            ->assertRedirect('/field')->assertSessionHasNoErrors()
            ->assertSessionHas('released.fruitName', 'Rainbow Fruit');

        $fresh = $blob->fresh();
        $this->assertNull($fresh->habitat_id);
        $this->assertNull($fresh->slot);
        $this->assertSame('2026-06-10 12:00:00', $fresh->released_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(['fruit_rainbow' => 1], $this->fruits($user));
    }

    public function test_each_fruit_can_be_drawn(): void
    {
        $user = $this->player();
        $expected = [[0.0, 'fruit_blue_moon'], [0.3, 'fruit_rainbow'], [0.6, 'fruit_black'], [0.99, 'fruit_bright']];

        $slot = 0;
        foreach ($expected as [$draw, $key]) {
            $this->drawFruit($draw);
            $blob = $this->blobAged($user, 'P9D', $slot++);
            $this->assertSame($key, app(BlobReleaseService::class)->release($user, $blob)->key);
        }
        $this->assertSame(array_fill_keys(array_column($expected, 1), 1), $this->fruits($user));
    }

    public function test_releasing_frees_the_habitat_slot_for_another_blob(): void
    {
        $user = $this->player();
        $field = $this->habitatOf($user, HabitatType::OpenField);
        $blob = $this->blobAged($user, 'P4D', 0);
        $this->drawFruit(0.0);

        app(BlobReleaseService::class)->release($user, $blob);

        $this->assertSame(0, app(HabitatService::class)->firstFreeSlot($field));
        $this->assertSame(0, $field->blobs()->count());
        $this->actingAs($user)->get('/field')->assertInertia(fn (Assert $page) => $page
            ->has('blobs', 0)
            ->where('habitats', fn ($habitats) => collect($habitats)->firstWhere('type', 'open_field')['occupied'] === 0));
        $this->actingAs($user)->get('/blobs')->assertInertia(fn (Assert $page) => $page->has('blobs', 0));
    }

    public function test_the_blob_record_and_its_ancestry_are_preserved(): void
    {
        $user = $this->player();
        $mother = $this->blobAged($user, 'P30D', 0);
        $father = $this->blobAged($user, 'P30D', 1);
        $child = $this->blobAged($user, 'P5D', 2, ['mother_id' => $mother->id, 'father_id' => $father->id]);
        $this->drawFruit(0.0, 0.0);

        app(BlobReleaseService::class)->release($user, $mother);
        app(BlobReleaseService::class)->release($user, $child);

        $this->assertDatabaseHas('blobs', ['id' => $mother->id]);
        $released = $child->fresh();
        $this->assertSame($mother->id, $released->mother_id);
        $this->assertSame($father->id, $released->father_id);
        $this->assertTrue($released->mother->isReleased());
        $this->assertSame($user->id, $released->user_id);
        // The released child still points to a released parent, which still exists.
        $this->assertSame($mother->name, $released->mother->name);
    }

    public function test_babies_and_juveniles_cannot_be_released(): void
    {
        $user = $this->player();
        $baby = $this->blobAged($user, 'PT23H59M', 0);
        $juvenile = $this->blobAged($user, 'P2DT23H59M', 1);
        $this->drawFruit(0.0, 0.0);

        foreach ([$baby, $juvenile] as $blob) {
            $this->actingAs($user)->post("/blobs/{$blob->id}/release")
                ->assertSessionHasErrors(['release' => 'Only adult Blobs can be released.']);
            $this->assertFalse($blob->fresh()->isReleased());
            $this->assertNotNull($blob->fresh()->habitat_id);
        }
        $this->assertSame([], $this->fruits($user));
    }

    public function test_a_blob_can_be_released_exactly_at_three_days(): void
    {
        $user = $this->player();
        $blob = $this->blobAged($user, 'P2DT23H59M59S');
        $this->drawFruit(0.0);

        $this->actingAs($user)->post("/blobs/{$blob->id}/release")->assertSessionHasErrors('release');

        $this->travelTo($this->now->addSecond());
        $this->actingAs($user)->post("/blobs/{$blob->id}/release")->assertSessionHasNoErrors();
        $this->assertTrue($blob->fresh()->isReleased());
    }

    public function test_another_players_blob_cannot_be_released(): void
    {
        $owner = $this->player();
        $other = $this->player();
        $blob = $this->blobAged($owner, 'P9D');
        $this->drawFruit(0.0, 0.0);

        $this->actingAs($other)->post("/blobs/{$blob->id}/release")->assertNotFound();
        $this->assertFalse($blob->fresh()->isReleased());

        // The service refuses as well, should another caller ever skip the controller's scoping.
        try {
            app(BlobReleaseService::class)->release($other, $blob);
            $this->fail('Expected BlobReleaseException');
        } catch (BlobReleaseException $exception) {
            $this->assertSame(BlobReleaseException::NOT_OWNER, $exception->reason);
        }
        $this->assertSame([], $this->fruits($other));
        $this->assertSame([], $this->fruits($owner));
    }

    public function test_an_already_released_blob_is_refused_and_pays_nothing_twice(): void
    {
        $user = $this->player();
        $blob = $this->blobAged($user, 'P9D');
        $this->drawFruit(0.0, 0.3, 0.6);

        $this->actingAs($user)->post("/blobs/{$blob->id}/release")->assertSessionHasNoErrors();
        foreach ([1, 2] as $_) {
            $this->actingAs($user)->post("/blobs/{$blob->id}/release")
                ->assertSessionHasErrors(['release' => 'This Blob has already been released.']);
        }

        $this->assertSame(['fruit_blue_moon' => 1], $this->fruits($user));
    }

    public function test_a_blob_in_an_active_breeding_session_cannot_be_released(): void
    {
        $user = $this->player();
        $mother = $this->blobAged($user, 'P9D', 0, ['gender' => 'female']);
        $father = $this->blobAged($user, 'P9D', 1, ['gender' => 'male']);
        BreedingSession::query()->create(SessionData::offspring() + [
            'user_id' => $user->id, 'mother_id' => $mother->id, 'father_id' => $father->id,
            'status' => 'active', 'started_at' => $this->now, 'ends_at' => $this->now->addMinutes(10),
        ]);
        $this->drawFruit(0.0, 0.0);

        foreach ([$mother, $father] as $parent) {
            $this->actingAs($user)->post("/blobs/{$parent->id}/release")
                ->assertSessionHasErrors(['release' => 'This Blob is currently breeding and cannot be released.']);
            $this->assertFalse($parent->fresh()->isReleased());
        }
        $this->assertSame([], $this->fruits($user));
    }

    public function test_the_release_is_rolled_back_when_the_reward_cannot_be_stored(): void
    {
        $user = $this->player();
        $blob = $this->blobAged($user, 'P9D', 3);
        $this->drawFruit(0.0);
        $this->app->bind(InventoryService::class, fn () => new class extends InventoryService
        {
            public function add(User $user, Item $item, int $quantity = 1): int
            {
                throw new InsufficientItemsException($item->key, $quantity);
            }
        });

        try {
            app(BlobReleaseService::class)->release($user, $blob);
            $this->fail('Expected the reward to fail');
        } catch (InsufficientItemsException) {
            $this->addToAssertionCount(1);
        }

        $fresh = $blob->fresh();
        $this->assertFalse($fresh->isReleased());
        $this->assertSame(3, $fresh->slot);
        $this->assertSame($this->habitatOf($user, HabitatType::OpenField)->id, $fresh->habitat_id);
        $this->assertSame(0, InventoryItem::count());
    }

    public function test_the_blob_resource_says_whether_a_blob_can_be_released(): void
    {
        $user = $this->player();
        $this->blobAged($user, 'P1D', 0);
        $this->blobAged($user, 'P3D', 1);

        $this->actingAs($user)->get('/field')->assertInertia(fn (Assert $page) => $page
            ->where('blobs.0.releaseBlockReason', 'not_adult')
            ->where('blobs.1.releaseBlockReason', null));
    }

    public function test_the_success_message_and_messages_follow_the_players_language(): void
    {
        $user = $this->player('de');
        $blob = $this->blobAged($user, 'P9D', 0, ['name' => 'Pip']);
        $this->drawFruit(0.0);

        $this->actingAs($user)->from('/field')->post("/blobs/{$blob->id}/release")
            ->assertSessionHas('released', ['blobName' => 'Pip', 'fruitName' => 'Blaumondfrucht']);

        $this->actingAs($user)->post("/blobs/{$blob->id}/release")
            ->assertSessionHasErrors(['release' => 'Dieser Blob wurde bereits freigelassen.']);

        $this->actingAs($user)->get('/field')->assertInertia(fn (Assert $page) => $page
            ->where('translations', fn ($t) => $t['release.confirm'] === 'Blob freilassen'
                && $t['nav.inventory'] === 'Inventar' && $t['coins.label'] === 'Münzen'));
    }

    public function test_the_flash_reaches_the_next_page_once(): void
    {
        $user = $this->player();
        $blob = $this->blobAged($user, 'P9D', 0, ['name' => 'Pip']);
        $this->drawFruit(0.6);

        $this->actingAs($user)->from('/field')->post("/blobs/{$blob->id}/release");
        $this->actingAs($user)->get('/field')->assertInertia(fn (Assert $page) => $page
            ->where('flash.released.blobName', 'Pip')->where('flash.released.fruitName', 'Black Fruit'));
        $this->actingAs($user)->get('/field')->assertInertia(fn (Assert $page) => $page
            ->where('flash.released', null));
    }

    public function test_guests_cannot_release(): void
    {
        $this->post('/blobs/1/release')->assertRedirect('/login');
    }
}
