<?php

namespace Tests\Feature;

use App\Enums\ColorModel;
use App\Enums\HabitatType;
use App\Enums\MeshMaterialModel;
use App\Enums\MeshModel;
use App\Models\Blob;
use App\Models\Habitat;
use App\Models\User;
use App\Services\Players\StarterSetup;
use App\ValueObjects\BlobGenes;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NurseryTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        // A controlled server clock: no test depends on the real date.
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

    /** A Blob of the given age (ISO 8601 duration) living in the player's Nursery. */
    private function nurseryBlob(User $user, string $age, int $slot = 0, array $attributes = []): Blob
    {
        return Blob::factory()->for($user, 'owner')->create([
            'birthday' => $this->now->sub(new \DateInterval($age)),
            'habitat_id' => $this->habitatOf($user, HabitatType::Nursery)->id,
            'slot' => $slot,
        ] + $attributes);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/breeding')->assertRedirect('/login');
    }

    public function test_the_old_nursery_route_redirects_to_the_breeding_page(): void
    {
        $this->actingAs($this->player())->get('/nursery')->assertRedirect('/breeding')->assertStatus(301);
    }

    public function test_the_page_shows_the_breeding_box_above_the_nursery_and_all_nursery_blobs(): void
    {
        $user = $this->player();
        $this->nurseryBlob($user, 'PT6H', 0);
        $this->nurseryBlob($user, 'P3D', 1);

        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->component('Breeding/Index')
            ->where('session', null)
            ->has('nurseryBlobs', 2)
            ->has('habitats', 5)
            ->has('blobs', 0));
    }

    public function test_an_empty_nursery_renders_with_its_capacity(): void
    {
        $user = $this->player();

        $this->actingAs($user)->get('/breeding')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Breeding/Index')
            ->has('nurseryBlobs', 0)
            ->has('habitats', 5)
            ->where('habitats', fn ($habitats) => collect($habitats)->firstWhere('type', 'nursery')['capacity'] === 3));
    }

    public function test_the_page_lists_only_nursery_blobs_with_their_growth_data(): void
    {
        $user = $this->player();
        $baby = $this->nurseryBlob($user, 'PT6H', 0, ['genes' => $this->genesWithSize(1.6)]);
        $juvenile = $this->nurseryBlob($user, 'P2D', 1);
        $adult = $this->nurseryBlob($user, 'P3D', 2);
        Blob::factory()->for($user, 'owner')->create([
            'habitat_id' => $this->habitatOf($user, HabitatType::BlobBox)->id, 'slot' => 0,
        ]);

        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->has('nurseryBlobs', 3)
            ->where('nurseryBlobs.0.id', $baby->id)
            ->where('nurseryBlobs.0.growthStage', 'baby')
            ->where('nurseryBlobs.0.growthMultiplier', 0.5)
            ->where('nurseryBlobs.0.visualSize', 0.8)
            ->where('nurseryBlobs.0.genes.size', 1.6)
            ->where('nurseryBlobs.0.ageSeconds', 6 * 3600)
            ->where('nurseryBlobs.0.adultAt', $this->now->subHours(6)->addDays(3)->toIso8601ZuluString())
            ->where('nurseryBlobs.0.nextStageAt', $this->now->subHours(6)->addDay()->toIso8601ZuluString())
            ->where('nurseryBlobs.0.lockReason', 'nursery_not_adult')
            ->where('nurseryBlobs.1.id', $juvenile->id)
            ->where('nurseryBlobs.1.growthStage', 'juvenile')
            ->where('nurseryBlobs.1.growthMultiplier', 0.75)
            ->where('nurseryBlobs.2.id', $adult->id)
            ->where('nurseryBlobs.2.growthStage', 'adult')
            ->where('nurseryBlobs.2.growthMultiplier', 1)
            ->where('nurseryBlobs.2.nextStageAt', null)
            ->where('nurseryBlobs.2.lockReason', null));
    }

    public function test_stages_change_with_the_server_clock_without_any_stored_update(): void
    {
        $user = $this->player();
        $blob = $this->nurseryBlob($user, 'PT23H');
        $storedBirthday = $blob->fresh()->birthday->toIso8601String();
        $storedGenes = $blob->fresh()->getRawOriginal('genes');

        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->where('nurseryBlobs.0.growthStage', 'baby'));

        $this->travelTo($this->now->addHours(2));
        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->where('nurseryBlobs.0.growthStage', 'juvenile'));

        $this->travelTo($this->now->addDays(2)->addHours(2));
        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->where('nurseryBlobs.0.growthStage', 'adult')
            ->where('nurseryBlobs.0.lockReason', null));

        // Nothing was written: only the clock moved.
        $fresh = $blob->fresh();
        $this->assertSame($storedBirthday, $fresh->birthday->toIso8601String());
        $this->assertSame($storedGenes, $fresh->getRawOriginal('genes'));
    }

    public function test_the_nursery_page_is_localized(): void
    {
        $user = $this->player('de');

        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->where('translations', fn ($translations) => $translations['nursery.title'] === 'Kinderstube'
                && $translations['nursery.ready'] === 'Bereit zum Umziehen'
                && $translations['nav.breeding'] === 'Zucht' && ! isset($translations['nav.nursery'])));
    }

    public function test_an_adult_can_move_to_a_box_and_frees_its_nursery_slot(): void
    {
        $user = $this->player();
        $adult = $this->nurseryBlob($user, 'P3D', 1);
        $box = $this->habitatOf($user, HabitatType::BlobBox);

        $this->actingAs($user)->from('/breeding')->post("/blobs/{$adult->id}/move", ['habitat_id' => $box->id])
            ->assertRedirect('/breeding')->assertSessionHasNoErrors();

        $this->assertSame($box->id, $adult->fresh()->habitat_id);
        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->has('nurseryBlobs', 0)
            ->where('habitats', fn ($habitats) => collect($habitats)->firstWhere('type', 'nursery')['occupied'] === 0));
    }

    public function test_an_adult_can_move_to_the_open_field(): void
    {
        $user = $this->player();
        $adult = $this->nurseryBlob($user, 'P5D');
        $field = $this->habitatOf($user, HabitatType::OpenField);

        $this->actingAs($user)->post("/blobs/{$adult->id}/move", ['habitat_id' => $field->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($field->id, $adult->fresh()->habitat_id);
    }

    public function test_babies_and_juveniles_cannot_leave_the_nursery(): void
    {
        $user = $this->player();
        $baby = $this->nurseryBlob($user, 'PT23H59M', 0);
        $juvenile = $this->nurseryBlob($user, 'P2DT23H59M', 1);
        $box = $this->habitatOf($user, HabitatType::BlobBox);

        foreach ([$baby, $juvenile] as $blob) {
            $this->actingAs($user)->post("/blobs/{$blob->id}/move", ['habitat_id' => $box->id])
                ->assertSessionHasErrors(['habitat_id' => 'Blobs can leave the Nursery once they are adults.']);
            $this->assertSame($this->habitatOf($user, HabitatType::Nursery)->id, $blob->fresh()->habitat_id);
        }
        $this->assertSame(0, $box->blobs()->count());
    }

    public function test_a_blob_becomes_movable_exactly_at_three_days(): void
    {
        $user = $this->player();
        $blob = $this->nurseryBlob($user, 'P2DT23H59M59S');
        $box = $this->habitatOf($user, HabitatType::BlobBox);

        $this->actingAs($user)->post("/blobs/{$blob->id}/move", ['habitat_id' => $box->id])
            ->assertSessionHasErrors('habitat_id');

        $this->travelTo($this->now->addSecond());
        $this->actingAs($user)->post("/blobs/{$blob->id}/move", ['habitat_id' => $box->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($box->id, $blob->fresh()->habitat_id);
    }

    public function test_adults_cannot_move_into_full_habitats(): void
    {
        $user = $this->player();
        $adult = $this->nurseryBlob($user, 'P4D');
        $box = $this->habitatOf($user, HabitatType::BlobBox);
        Blob::factory()->for($user, 'owner')->create(['habitat_id' => $box->id, 'slot' => 0]);

        $field = $this->habitatOf($user, HabitatType::OpenField);
        foreach (range(0, $field->capacity - 1) as $slot) {
            Blob::factory()->for($user, 'owner')->create(['habitat_id' => $field->id, 'slot' => $slot]);
        }

        foreach ([$box, $field] as $full) {
            $this->actingAs($user)->post("/blobs/{$adult->id}/move", ['habitat_id' => $full->id])
                ->assertSessionHasErrors(['habitat_id' => 'That habitat is full.']);
        }
        $this->assertSame($this->habitatOf($user, HabitatType::Nursery)->id, $adult->fresh()->habitat_id);
    }

    public function test_nobody_can_move_a_blob_back_into_the_nursery(): void
    {
        $user = $this->player();
        $blob = Blob::factory()->for($user, 'owner')->create([
            'habitat_id' => $this->habitatOf($user, HabitatType::OpenField)->id, 'slot' => 0,
        ]);

        $this->actingAs($user)->post("/blobs/{$blob->id}/move", [
            'habitat_id' => $this->habitatOf($user, HabitatType::Nursery)->id,
        ])->assertSessionHasErrors('habitat_id');
    }

    public function test_the_other_pages_receive_the_growth_data_too(): void
    {
        $user = $this->player();
        Blob::factory()->for($user, 'owner')->create([
            'birthday' => $this->now->subDay(),
            'habitat_id' => $this->habitatOf($user, HabitatType::OpenField)->id, 'slot' => 0,
        ]);

        $this->actingAs($user)->get('/field')->assertInertia(fn (Assert $page) => $page
            ->where('blobs.0.growthStage', 'juvenile')
            ->where('blobs.0.growthMultiplier', 0.75));
    }

    private function genesWithSize(float $size): BlobGenes
    {
        return new BlobGenes(
            ColorModel::Unicolor, ['#336699'], ['#112233'],
            MeshModel::Round, MeshMaterialModel::Smooth, $size,
        );
    }
}
