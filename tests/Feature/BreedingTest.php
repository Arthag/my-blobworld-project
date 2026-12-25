<?php

namespace Tests\Feature;

use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use App\Enums\CoinReason;
use App\Enums\GrowthStage;
use App\Enums\HabitatType;
use App\Exceptions\BreedingException;
use App\Models\Blob;
use App\Models\BreedingSession;
use App\Models\CoinTransaction;
use App\Models\Habitat;
use App\Models\User;
use App\Services\Breeding\BreedingService;
use App\Services\Economy\CoinService;
use App\Services\Genetics\RandomSource;
use App\Services\Habitats\HabitatService;
use App\Services\Players\StarterSetup;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SeededRandomSource;
use Tests\Support\SessionData;
use Tests\TestCase;

class BreedingTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = CarbonImmutable::parse('2026-06-10 12:00:00', 'UTC');
        $this->travelTo($this->now);
        $this->app->instance(RandomSource::class, new SeededRandomSource(1234));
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

    private static int $slot = 0;

    /** A new empty Blob Box for the player (more than the three starter boxes, so tests can use many parents). */
    private function newBox(User $user): Habitat
    {
        return Habitat::query()->create([
            'user_id' => $user->id,
            'type' => HabitatType::BlobBox,
            'capacity' => 1,
            'position' => $user->habitats()->where('type', HabitatType::BlobBox)->max('position') + 1,
        ]);
    }

    /** A Blob of the given age and gender in its own Blob Box (parents must be in a Blob Box). */
    private function blob(User $user, BlobGender $gender, string $age = 'P10D', array $attributes = []): Blob
    {
        $location = array_key_exists('habitat_id', $attributes) ? [] : ['habitat_id' => $this->newBox($user)->id, 'slot' => 0];

        return Blob::factory()->for($user, 'owner')->create([
            'gender' => $gender,
            'birthday' => $this->now->sub(new \DateInterval($age)),
        ] + $attributes + $location);
    }

    private function pair(User $user): array
    {
        self::$slot = 0;

        return [$this->blob($user, BlobGender::Female), $this->blob($user, BlobGender::Male)];
    }

    private function service(): BreedingService
    {
        return app(BreedingService::class);
    }

    private function fillNursery(User $user): void
    {
        $nursery = $this->habitatOf($user, HabitatType::Nursery);
        foreach (range(0, $nursery->capacity - 1) as $slot) {
            Blob::factory()->for($user, 'owner')->create([
                'birthday' => $this->now->subHour(), 'habitat_id' => $nursery->id, 'slot' => $slot,
            ]);
        }
    }

    private function readySession(User $user, string $late = 'PT0S'): BreedingSession
    {
        [$mother, $father] = $this->pair($user);
        $session = $this->service()->start($user, $mother, $father);
        $this->travelTo($this->now->addMinutes(10)->add(new \DateInterval($late)));

        return $session;
    }

    // ---- starting -------------------------------------------------------------------------

    public function test_a_session_starts_with_a_ten_minute_timer_and_stored_offspring(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);

        $session = $this->service()->start($user, $mother, $father);

        $this->assertSame(BreedingSessionStatus::Active, $session->status);
        $this->assertTrue($session->started_at->equalTo($this->now));
        $this->assertTrue($session->ends_at->equalTo($this->now->addMinutes(10)));
        $this->assertNotNull($session->offspring_genes);
        $this->assertNotNull($session->offspring_gender);
        $this->assertSame($mother->id, $session->mother_id);
        $this->assertSame($father->id, $session->father_id);
        $this->assertTrue($mother->fresh()->isBreeding());
        $this->assertTrue($father->fresh()->isBreeding());
    }

    public function test_the_pair_must_be_one_female_and_one_male(): void
    {
        $user = $this->player();
        self::$slot = 0;
        $f1 = $this->blob($user, BlobGender::Female);
        $f2 = $this->blob($user, BlobGender::Female);
        $m1 = $this->blob($user, BlobGender::Male);
        $m2 = $this->blob($user, BlobGender::Male);

        foreach ([[$f1, $f2], [$m1, $m2], [$m1, $f1]] as [$mother, $father]) {
            $this->assertStartFails('wrong_gender', $user, $mother, $father);
        }
    }

    public function test_a_blob_cannot_breed_with_itself(): void
    {
        $user = $this->player();
        [$mother] = $this->pair($user);

        $this->assertStartFails('same_blob', $user, $mother, $mother);
    }

    public function test_both_parents_must_be_adults(): void
    {
        $user = $this->player();
        self::$slot = 0;
        $mother = $this->blob($user, BlobGender::Female);
        $baby = $this->blob($user, BlobGender::Male, 'PT1H');
        $juvenile = $this->blob($user, BlobGender::Male, 'P2DT23H59M');
        $nearlyAdult = $this->blob($user, BlobGender::Male, 'P2DT23H59M59S');

        foreach ([$baby, $juvenile, $nearlyAdult] as $father) {
            $this->assertStartFails('not_adult', $user, $mother, $father);
        }
        $this->travelTo($this->now->addSecond());
        $this->service()->start($user, $mother->fresh(), $nearlyAdult->fresh());
        $this->assertSame(1, BreedingSession::count());
    }

    public function test_released_blobs_cannot_breed(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $father->update(['habitat_id' => null, 'slot' => null, 'released_at' => now()]);

        $this->assertStartFails('released', $user, $mother, $father->fresh());
    }

    public function test_a_blob_can_only_be_in_one_active_session(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $otherFather = $this->blob($user, BlobGender::Male);
        $this->service()->start($user, $mother, $father);

        $this->assertStartFails('already_breeding', $user, $mother->fresh(), $otherFather);
    }

    public function test_the_breeding_box_holds_one_pair_until_collection(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $mother2 = $this->blob($user, BlobGender::Female);
        $father2 = $this->blob($user, BlobGender::Male);
        $this->service()->start($user, $mother, $father);

        $this->assertStartFails('box_busy', $user, $mother2, $father2);

        // Even when the timer has finished: the offspring has to be collected first.
        $this->travelTo($this->now->addHour());
        $this->assertStartFails('box_busy', $user, $mother2, $father2);
    }

    public function test_the_database_still_allows_only_one_active_session_per_player(): void
    {
        // Milestone 10 replaced the per-Blob unique indexes with service checks (a community parent is free
        // again at ends_at); the one-session-per-player index of the Breeding Box remains.
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        [$m2, $f2] = $this->pair($user);
        $this->service()->start($user, $mother, $father);

        $this->expectException(QueryException::class);
        BreedingSession::query()->create(SessionData::offspring() + [
            'user_id' => $user->id, 'mother_id' => $m2->id, 'father_id' => $f2->id,
            'started_at' => now(), 'ends_at' => now()->addMinutes(10),
        ]);
    }

    public function test_siblings_and_parent_offspring_pairs_may_breed(): void
    {
        $user = $this->player();
        self::$slot = 0;
        $mother = $this->blob($user, BlobGender::Female);
        $father = $this->blob($user, BlobGender::Male);
        $daughter = $this->blob($user, BlobGender::Female, 'P5D', ['mother_id' => $mother->id, 'father_id' => $father->id]);
        $son = $this->blob($user, BlobGender::Male, 'P5D', ['mother_id' => $mother->id, 'father_id' => $father->id]);

        $siblings = $this->service()->start($user, $daughter, $son);
        $this->travelTo($this->now->addMinutes(10));
        $this->service()->collect($user, $siblings);

        $withParent = $this->service()->start($user, $daughter->fresh(), $father->fresh());
        $this->assertSame($daughter->id, $withParent->mother_id);
    }

    public function test_another_players_blobs_cannot_be_used(): void
    {
        $user = $this->player();
        $other = $this->player();
        [$mother, $father] = $this->pair($other);

        $this->assertStartFails('not_owner', $user, $mother, $father);
        $this->actingAs($user)->post('/breeding', ['mother_id' => $mother->id, 'father_id' => $father->id])->assertNotFound();
    }

    public function test_the_parents_keep_their_habitats_while_breeding(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $habitatId = $mother->habitat_id;
        $this->service()->start($user, $mother, $father);

        $this->assertSame($habitatId, $mother->fresh()->habitat_id);
        $this->assertSame('breeding', app(HabitatService::class)->lockReason($mother->fresh()));
    }

    // ---- location rule: only Blobs in a Blob Box breed ------------------------------------

    public function test_blobs_in_blob_boxes_can_breed(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);

        $this->assertSame('blob_box', $mother->habitat->type->value);
        $this->assertNull($this->service()->blockReason($mother));
        $this->service()->start($user, $mother, $father);
        $this->assertSame(1, BreedingSession::count());
    }

    public function test_open_field_blobs_cannot_breed(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $field = $this->habitatOf($user, HabitatType::OpenField);
        $fieldFather = $this->blob($user, BlobGender::Male, 'P10D', ['habitat_id' => $field->id, 'slot' => 0]);
        $fieldMother = $this->blob($user, BlobGender::Female, 'P10D', ['habitat_id' => $field->id, 'slot' => 1]);

        $this->assertStartFails('not_in_box', $user, $mother, $fieldFather);
        $this->assertStartFails('not_in_box', $user, $fieldMother, $father);
        $this->assertSame('not_in_box', $this->service()->blockReason($fieldFather));
        $this->actingAs($user)->post('/breeding', ['mother_id' => $fieldMother->id, 'father_id' => $father->id])
            ->assertSessionHasErrors(['breeding' => 'Only Blobs in a Blob Box can breed.']);
        $this->assertSame(0, BreedingSession::count());
    }

    public function test_nursery_blobs_cannot_breed_even_when_adult(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $nursery = $this->habitatOf($user, HabitatType::Nursery);
        $adultInNursery = $this->blob($user, BlobGender::Male, 'P9D', ['habitat_id' => $nursery->id, 'slot' => 0]);

        $this->assertStartFails('not_in_box', $user, $mother, $adultInNursery);
    }

    public function test_a_blob_without_a_habitat_cannot_breed(): void
    {
        $user = $this->player();
        [$mother] = $this->pair($user);
        $homeless = $this->blob($user, BlobGender::Male, 'P10D', ['habitat_id' => null, 'slot' => null]);

        $this->assertStartFails('not_in_box', $user, $mother, $homeless);
    }

    public function test_moving_an_adult_from_the_open_field_to_a_box_makes_it_eligible(): void
    {
        $user = $this->player();
        [$mother] = $this->pair($user);
        $father = $this->blob($user, BlobGender::Male, 'P10D', [
            'habitat_id' => $this->habitatOf($user, HabitatType::OpenField)->id, 'slot' => 0,
        ]);
        $this->assertStartFails('not_in_box', $user, $mother, $father);

        app(HabitatService::class)->move($father, $this->newBox($user));

        $this->service()->start($user, $mother, $father->fresh());
        $this->assertSame(1, BreedingSession::count());
    }

    public function test_the_parent_selection_only_offers_eligible_blobs(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $field = $this->habitatOf($user, HabitatType::OpenField);
        $this->blob($user, BlobGender::Female, 'P10D', ['habitat_id' => $field->id, 'slot' => 0]);
        $this->blob($user, BlobGender::Male, 'P2D', ['habitat_id' => $this->newBox($user)->id, 'slot' => 0]);
        $this->blob($user, BlobGender::Male, 'P9D', ['habitat_id' => $this->habitatOf($user, HabitatType::Nursery)->id, 'slot' => 0]);

        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->has('blobs', 2)
            ->where('blobs', fn ($blobs) => collect($blobs)->pluck('id')->sort()->values()->all() === [$mother->id, $father->id]));
    }

    public function test_without_an_eligible_pair_the_page_has_nothing_to_choose(): void
    {
        $user = $this->player();
        $field = $this->habitatOf($user, HabitatType::OpenField);
        $this->blob($user, BlobGender::Female, 'P10D', ['habitat_id' => $field->id, 'slot' => 0]);
        $this->blob($user, BlobGender::Male, 'P10D', ['habitat_id' => $field->id, 'slot' => 1]);

        $this->actingAs($user)->get('/breeding')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Breeding/Index')->has('blobs', 0)
            ->where('translations', fn ($t) => str_contains($t['breeding.no_pair'], 'Blob Box')));
    }

    public function test_the_breeding_page_has_both_sections_and_the_navigation_uses_one_route(): void
    {
        $user = $this->player();

        $this->actingAs($user)->get('/breeding')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Breeding/Index')
            ->has('session')->has('blobs')->has('nurseryBlobs')->has('habitats', 5)
            ->where('translations', fn ($t) => $t['nav.breeding'] === 'Breeding'
                && $t['breeding.box_title'] === 'Breeding Box' && $t['nursery.title'] === 'Nursery'
                && ! isset($t['nav.nursery'])));

        $this->actingAs($this->player('de'))->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->where('translations', fn ($t) => $t['nav.breeding'] === 'Zucht' && $t['breeding.box_title'] === 'Zuchtbox'));
    }

    public function test_collecting_redirects_to_the_breeding_page_with_the_nursery_updated(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);

        $this->actingAs($user)->post("/breeding/{$session->id}/collect")->assertRedirect('/breeding');
        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->has('nurseryBlobs', 1)->where('session', null)->has('blobs', 2));
    }

    // ---- stored offspring, hidden until ready ------------------------------------------------

    public function test_the_offspring_is_hidden_until_the_timer_has_finished(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $session = $this->service()->start($user, $mother, $father);

        $response = $this->actingAs($user)->get('/breeding');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Breeding/Index')
            ->where('session.ready', false)
            ->where('session.offspring', null)
            ->where('session.secondsRemaining', 600)
            ->has('blobs', 0));
        $this->assertStringNotContainsString('offspring_genes', $response->getContent());
        $this->assertStringNotContainsString('offspringGenes', $response->getContent());
        $this->assertStringNotContainsString($session->offspring_genes->colors[0], strtolower((string) json_encode($response->viewData('page')['props']['session'] ?? [])));

        $this->travelTo($this->now->addMinutes(10));
        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->where('session.ready', true)
            ->where('session.secondsRemaining', 0)
            ->where('session.offspring.genes', $session->offspring_genes->toArray())
            ->where('session.offspring.gender', $session->offspring_gender->value));
    }

    public function test_the_genes_are_generated_once_and_never_change(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $session = $this->service()->start($user, $mother, $father);
        $stored = $session->fresh()->offspring_genes->toArray();
        $gender = $session->fresh()->offspring_gender;

        // Refreshing the page and the end of the timer must not roll again (the random source is now different).
        $this->app->instance(RandomSource::class, new SeededRandomSource(999));
        $this->actingAs($user)->get('/breeding');
        $this->travelTo($this->now->addMinutes(10));
        $this->actingAs($user)->get('/breeding');
        $this->assertSame($stored, $session->fresh()->offspring_genes->toArray());

        $blob = $this->service()->collect($user, $session);

        $this->assertSame($stored, $blob->fresh()->genes->toArray());
        $this->assertSame($gender, $blob->fresh()->gender);
    }

    public function test_the_stored_offspring_comes_from_the_genetics_service(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);

        $session = $this->service()->start($user, $mother, $father);
        $genes = $session->offspring_genes;

        $this->assertContains($genes->meshMaterialModel, [$mother->genes->meshMaterialModel, $father->genes->meshMaterialModel]);
        $this->assertGreaterThanOrEqual(0.5, $genes->size);
        $this->assertLessThanOrEqual(2.0, $genes->size);
    }

    // ---- collecting ------------------------------------------------------------------------

    public function test_collecting_early_is_refused(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);
        $session = $this->service()->start($user, $mother, $father);
        $this->travelTo($this->now->addMinutes(10)->subSecond());

        $this->actingAs($user)->post("/breeding/{$session->id}/collect")
            ->assertSessionHasErrors(['collect' => 'The offspring is not ready yet.']);

        $this->assertSame(0, Blob::where('mother_id', $mother->id)->count());
        $this->assertSame(0, app(CoinService::class)->balance($user));
    }

    public function test_collecting_creates_the_offspring_in_the_nursery_and_pays_ten_coins(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);

        $this->actingAs($user)->post("/breeding/{$session->id}/collect")
            ->assertRedirect('/breeding')->assertSessionHasNoErrors()
            ->assertSessionHas('collected.coins', 10)
            ->assertSessionHas('collected.achievements.0.key', 'first_breed');

        $session = $session->fresh();
        $blob = $session->offspring;
        $nursery = $this->habitatOf($user, HabitatType::Nursery);
        $this->assertSame(BreedingSessionStatus::Collected, $session->status);
        $this->assertNotNull($session->collected_at);
        $this->assertSame($nursery->id, $blob->habitat_id);
        $this->assertSame(0, $blob->slot);
        $this->assertNull($blob->getRawOriginal('name'));
        $this->assertSame($session->mother_id, $blob->mother_id);
        $this->assertSame($session->father_id, $blob->father_id);
        $this->assertSame($user->id, $blob->user_id);
        $this->assertSame(GrowthStage::Baby, $blob->growthStage());
        $this->assertSame(10, app(CoinService::class)->balance($user));
        $this->assertSame(CoinReason::BreedingReward, CoinTransaction::where('user_id', $user->id)->sole()->reason);
    }

    public function test_the_parents_are_free_again_after_collection(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);
        $mother = $session->mother;
        $this->assertSame('breeding', app(HabitatService::class)->lockReason($mother));

        $this->service()->collect($user, $session);

        $this->assertNull(app(HabitatService::class)->lockReason($mother->fresh()));
        $this->assertNull($this->service()->blockReason($mother->fresh()));
        // and a new session can start with them
        $this->service()->start($user, $mother->fresh(), $session->father->fresh());
        $this->assertSame(2, BreedingSession::count());
    }

    public function test_repeated_collection_never_duplicates_the_offspring_or_the_reward(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);

        $this->actingAs($user)->post("/breeding/{$session->id}/collect")->assertSessionHasNoErrors();
        foreach ([1, 2, 3] as $_) {
            $this->actingAs($user)->post("/breeding/{$session->id}/collect")
                ->assertSessionHasErrors(['collect' => 'This offspring has already been collected.']);
        }

        $this->assertSame(1, Blob::where('mother_id', $session->mother_id)->where('father_id', $session->father_id)->count());
        $this->assertSame(10, app(CoinService::class)->balance($user));
        $this->assertSame(1, CoinTransaction::where('user_id', $user->id)->count());
        $this->assertSame(1, $this->habitatOf($user, HabitatType::Nursery)->blobs()->count());
    }

    public function test_only_the_owner_can_collect(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);

        $this->actingAs($this->player())->post("/breeding/{$session->id}/collect")->assertNotFound();
        $this->assertSame(BreedingSessionStatus::Active, $session->fresh()->status);
    }

    // ---- full Nursery -----------------------------------------------------------------------

    public function test_a_full_nursery_rejects_collection_and_changes_nothing(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);
        $genes = $session->fresh()->offspring_genes->toArray();
        $this->fillNursery($user);
        $blobCount = Blob::count();

        $this->actingAs($user)->post("/breeding/{$session->id}/collect")
            ->assertSessionHasErrors(['collect' => 'The Nursery is full. Move an adult out of the Nursery, then collect again.']);

        $fresh = $session->fresh();
        $this->assertSame(BreedingSessionStatus::Active, $fresh->status);
        $this->assertNull($fresh->collected_at);
        $this->assertNull($fresh->offspring_id);
        $this->assertTrue($fresh->isReady());
        $this->assertSame($genes, $fresh->offspring_genes->toArray());
        $this->assertSame($blobCount, Blob::count());
        $this->assertSame(0, app(CoinService::class)->balance($user));
        $this->assertSame(0, CoinTransaction::count());
        // The parents stay unavailable and the Box stays busy.
        $this->assertTrue($session->mother->fresh()->isBreeding());
        [$otherMother, $otherFather] = [$this->blob($user, BlobGender::Female), $this->blob($user, BlobGender::Male)];
        $this->assertStartFails('box_busy', $user, $otherMother, $otherFather);
        $this->assertStartFails('already_breeding', $user, $session->mother->fresh(), $otherFather);
    }

    public function test_collection_works_once_a_nursery_slot_is_free(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);
        $this->fillNursery($user);
        $this->actingAs($user)->post("/breeding/{$session->id}/collect")->assertSessionHasErrors('collect');

        // An adult leaves the Nursery, freeing slot 1.
        $nursery = $this->habitatOf($user, HabitatType::Nursery);
        $leaver = $nursery->blobs()->where('slot', 1)->firstOrFail();
        $leaver->update(['birthday' => $this->now->subDays(5)]);
        app(HabitatService::class)->move($leaver, $this->habitatOf($user, HabitatType::BlobBox));

        $this->actingAs($user)->post("/breeding/{$session->id}/collect")->assertSessionHasNoErrors();

        $this->assertSame(1, $session->fresh()->offspring->slot);
        $this->assertSame(10, app(CoinService::class)->balance($user));
    }

    // ---- late collection --------------------------------------------------------------------

    public function test_the_birthday_is_the_scheduled_end_even_when_collected_late(): void
    {
        $user = $this->player();
        $session = $this->readySession($user, 'PT5H');

        $blob = $this->service()->collect($user, $session);

        $this->assertTrue($blob->birthday->equalTo($this->now->addMinutes(10)));
        $this->assertSame(GrowthStage::Baby, $blob->growthStage());
        $this->assertSame(5 * 3600, $blob->ageInSeconds());
    }

    public function test_a_late_collected_offspring_can_be_a_juvenile_or_an_adult(): void
    {
        $user = $this->player();
        $session = $this->readySession($user, 'P1DT1H');
        $juvenile = $this->service()->collect($user, $session);
        $this->assertSame(GrowthStage::Juvenile, $juvenile->growthStage());

        // The next pair, collected 4 days late.
        $this->travelTo($this->now);
        self::$slot = 4;
        $second = $this->service()->start($user, $this->blob($user, BlobGender::Female), $this->blob($user, BlobGender::Male));
        $this->travelTo($second->ends_at->addDays(4));
        $adult = $this->service()->collect($user, $second);

        $this->assertSame(GrowthStage::Adult, $adult->growthStage());
        $this->assertTrue($adult->birthday->equalTo($second->ends_at));
        $this->assertNull(app(HabitatService::class)->lockReason($adult->fresh()->load('habitat')));

        // An adult offspring can leave the Nursery immediately, and be released.
        $box = $this->habitatOf($user, HabitatType::BlobBox);
        $this->actingAs($user)->post("/blobs/{$adult->id}/move", ['habitat_id' => $box->id])->assertSessionHasNoErrors();
        $this->assertSame($box->id, $adult->fresh()->habitat_id);
    }

    // ---- atomicity --------------------------------------------------------------------------

    public function test_everything_rolls_back_when_the_reward_cannot_be_paid(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);
        $this->app->bind(CoinService::class, fn () => new class extends CoinService
        {
            public function credit(User $user, int $amount, CoinReason $reason): CoinTransaction
            {
                throw new \RuntimeException('ledger down');
            }
        });
        $blobCount = Blob::count();

        try {
            app(BreedingService::class)->collect($user, $session);
            $this->fail('Expected the reward to fail');
        } catch (\RuntimeException) {
            $this->addToAssertionCount(1);
        }

        $fresh = $session->fresh();
        $this->assertSame(BreedingSessionStatus::Active, $fresh->status);
        $this->assertNull($fresh->offspring_id);
        $this->assertSame($blobCount, Blob::count());
        $this->assertTrue($fresh->mother->isBreeding());
    }

    // ---- HTTP -------------------------------------------------------------------------------

    public function test_starting_through_the_breeding_page(): void
    {
        $user = $this->player();
        [$mother, $father] = $this->pair($user);

        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->component('Breeding/Index')->where('session', null)->has('blobs', 2)
            ->where('blobs.0.breedBlockReason', null));

        $this->actingAs($user)->from('/breeding')->post('/breeding', ['mother_id' => $mother->id, 'father_id' => $father->id])
            ->assertRedirect('/breeding')->assertSessionHasNoErrors();

        $this->actingAs($user)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->where('session.mother.id', $mother->id)->where('session.father.id', $father->id)
            ->where('session.mother.isBreeding', true));
        $this->actingAs($user)->get('/boxes')->assertInertia(fn (Assert $page) => $page
            ->where('blobs.0.lockReason', 'breeding')->where('blobs.0.releaseBlockReason', 'breeding'));
    }

    public function test_breeding_errors_follow_the_players_language(): void
    {
        $user = $this->player('de');
        [$mother] = $this->pair($user);

        $this->actingAs($user)->post('/breeding', ['mother_id' => $mother->id, 'father_id' => $mother->id])
            ->assertSessionHasErrors(['breeding' => 'Ein Blob kann sich nicht mit sich selbst paaren.']);
    }

    public function test_the_page_requires_login_and_valid_input(): void
    {
        $this->get('/breeding')->assertRedirect('/login');
        $this->post('/breeding/1/collect')->assertRedirect('/login');
        $this->actingAs($this->player())->post('/breeding', [])->assertSessionHasErrors(['mother_id', 'father_id']);
    }

    private function assertStartFails(string $reason, User $user, Blob $mother, Blob $father): void
    {
        try {
            $this->service()->start($user, $mother, $father);
            $this->fail("Expected the start to fail with {$reason}");
        } catch (BreedingException $exception) {
            $this->assertSame($reason, $exception->reason);
        }
    }
}
