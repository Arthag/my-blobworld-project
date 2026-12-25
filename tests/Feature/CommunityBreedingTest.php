<?php

namespace Tests\Feature;

use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use App\Enums\CoinReason;
use App\Enums\HabitatType;
use App\Exceptions\BreedingException;
use App\Exceptions\OfferException;
use App\Models\Blob;
use App\Models\BreedingOffer;
use App\Models\BreedingSession;
use App\Models\CoinTransaction;
use App\Models\Habitat;
use App\Models\User;
use App\Services\Breeding\BreedingService;
use App\Services\Community\BreedingOfferService;
use App\Services\Economy\CoinService;
use App\Services\Genetics\RandomSource;
use App\Services\Players\StarterSetup;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SeededRandomSource;
use Tests\Support\SessionData;
use Tests\TestCase;

/** Milestone 10: community breeding offers (docs/decisions.md section 17). */
class CommunityBreedingTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = CarbonImmutable::parse('2026-06-10 12:00:00', 'UTC');
        $this->travelTo($this->now);
        $this->app->instance(RandomSource::class, new SeededRandomSource(99));
    }

    private function player(?string $name = null, int $coins = 0): User
    {
        $user = User::factory()->create(['locale' => 'en'] + ($name ? ['name' => $name] : []));
        app(StarterSetup::class)->createFor($user);
        if ($coins > 0) {
            app(CoinService::class)->credit($user, $coins, CoinReason::AchievementReward);
        }

        return $user;
    }

    private function newBox(User $user): Habitat
    {
        return Habitat::query()->create([
            'user_id' => $user->id, 'type' => HabitatType::BlobBox, 'capacity' => 1,
            'position' => $user->habitats()->where('type', HabitatType::BlobBox)->max('position') + 1,
        ]);
    }

    private function blob(User $user, BlobGender $gender, string $age = 'P10D', array $attributes = []): Blob
    {
        $location = array_key_exists('habitat_id', $attributes) ? [] : ['habitat_id' => $this->newBox($user)->id, 'slot' => 0];

        return Blob::factory()->for($user, 'owner')->create([
            'gender' => $gender, 'birthday' => $this->now->sub(new \DateInterval($age)),
        ] + $attributes + $location);
    }

    private function breeding(): BreedingService
    {
        return app(BreedingService::class);
    }

    private function offers(): BreedingOfferService
    {
        return app(BreedingOfferService::class);
    }

    private function offer(User $owner, BlobGender $gender = BlobGender::Male, int $fee = 20): BreedingOffer
    {
        return $this->offers()->publish($owner, $this->blob($owner, $gender), $fee);
    }

    private function nursery(User $user): Habitat
    {
        return $user->habitats()->where('type', HabitatType::Nursery)->firstOrFail();
    }

    private function coins(User $user): int
    {
        return app(CoinService::class)->balance($user);
    }

    private function assertStartFails(string $reason, User $user, Blob $own, BreedingOffer $offer): void
    {
        try {
            $this->breeding()->startWithOffer($user, $own, $offer);
            $this->fail("Expected the start to fail with {$reason}");
        } catch (BreedingException $exception) {
            $this->assertSame($reason, $exception->reason);
        }
    }

    private function assertPublishFails(string $reason, User $user, Blob $blob, int $fee = 10): void
    {
        try {
            $this->offers()->publish($user, $blob, $fee);
            $this->fail("Expected publishing to fail with {$reason}");
        } catch (OfferException|BreedingException $exception) {
            $this->assertSame($reason, $exception->reason);
        }
    }

    // ---- publishing ------------------------------------------------------------------------

    public function test_only_eligible_blobs_can_be_offered(): void
    {
        $owner = $this->player();

        $this->assertPublishFails(BreedingException::NOT_ADULT, $owner, $this->blob($owner, BlobGender::Male, 'P1D'));
        $field = $owner->habitats()->where('type', HabitatType::OpenField)->firstOrFail();
        $this->assertPublishFails(BreedingException::NOT_IN_BOX, $owner, $this->blob($owner, BlobGender::Male, 'P10D', ['habitat_id' => $field->id, 'slot' => 0]));
        $this->assertPublishFails(BreedingException::RELEASED, $owner, $this->blob($owner, BlobGender::Male, 'P10D', ['released_at' => $this->now, 'habitat_id' => null, 'slot' => null]));

        $busy = $this->blob($owner, BlobGender::Male);
        $this->breeding()->start($owner, $this->blob($owner, BlobGender::Female), $busy);
        $this->assertPublishFails(BreedingException::ALREADY_BREEDING, $owner, $busy);

        $this->assertPublishFails(OfferException::NOT_OWNER, $owner, $this->blob($this->player(), BlobGender::Male));
        $this->assertSame(0, BreedingOffer::count());

        $this->assertNotNull($this->offers()->publish($owner, $this->blob($owner, BlobGender::Male), 10));
    }

    public function test_the_fee_must_be_between_one_and_one_hundred(): void
    {
        $owner = $this->player();
        $blob = $this->blob($owner, BlobGender::Male);

        $this->assertPublishFails(OfferException::INVALID_FEE, $owner, $blob, 0);
        $this->assertPublishFails(OfferException::INVALID_FEE, $owner, $blob, 101);
        $this->assertSame(1, $this->offers()->publish($owner, $blob, 1)->fee);
        $this->assertSame(100, $this->offers()->publish($owner, $this->blob($owner, BlobGender::Male), 100)->fee);
    }

    public function test_a_player_has_at_most_three_active_offers(): void
    {
        $owner = $this->player();
        $first = $this->offer($owner);
        $this->offer($owner);
        $this->offer($owner);

        $fourth = $this->blob($owner, BlobGender::Female);
        $this->assertPublishFails(OfferException::LIMIT_REACHED, $owner, $fourth);

        // Another player is not affected, and a withdrawn offer frees a place.
        $this->offer($this->player());
        $this->offers()->withdraw($owner, $first);
        $this->assertNotNull($this->offers()->publish($owner, $fourth, 10));
        $this->assertSame(3, $owner->breedingOffers()->live()->count());
    }

    public function test_a_blob_has_one_live_offer_and_the_database_agrees(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner);
        $this->assertPublishFails(OfferException::ALREADY_OFFERED, $owner, $offer->blob);

        $this->expectException(UniqueConstraintViolationException::class);
        BreedingOffer::query()->create(['user_id' => $owner->id, 'blob_id' => $offer->blob_id, 'fee' => 5]);
    }

    public function test_an_offered_blob_cannot_be_moved_or_released_until_withdrawn(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner);
        $field = $owner->habitats()->where('type', HabitatType::OpenField)->firstOrFail();

        $this->actingAs($owner)->post("/blobs/{$offer->blob_id}/move", ['habitat_id' => $field->id])->assertSessionHasErrors();
        $this->actingAs($owner)->post("/blobs/{$offer->blob_id}/release")->assertSessionHasErrors();
        $this->assertNull($offer->blob->fresh()->released_at);
        $this->assertSame(HabitatType::BlobBox, $offer->blob->fresh()->habitat->type);

        $this->actingAs($owner)->get('/blobs')->assertInertia(fn (Assert $page) => $page
            ->where('blobs.0.isOffered', true)->where('blobs.0.lockReason', 'offered'));

        $this->offers()->withdraw($owner, $offer);
        $this->actingAs($owner)->post("/blobs/{$offer->blob_id}/move", ['habitat_id' => $field->id])->assertSessionHasNoErrors();
    }

    public function test_the_owner_can_still_breed_an_offered_blob_when_it_is_available(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $mother = $this->blob($owner, BlobGender::Female);

        $session = $this->breeding()->start($owner, $mother, $offer->blob);

        $this->assertSame(BreedingSessionStatus::Active, $session->status);
        // While it breeds for its owner, the offer shows the Blob as busy, with no end time.
        $listed = $this->offers()->browse($this->player(), [])->first();
        $this->assertFalse($listed->availability['available']);
        $this->assertNull($listed->availability['availableAt']);
    }

    public function test_withdrawing_twice_or_someone_elses_offer_is_refused(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner);

        try {
            $this->offers()->withdraw($this->player(), $offer);
            $this->fail('Expected NOT_OWNER');
        } catch (OfferException $exception) {
            $this->assertSame(OfferException::NOT_OWNER, $exception->reason);
        }

        $this->offers()->withdraw($owner, $offer);
        $this->actingAs($owner)->delete("/community/offers/{$offer->id}")->assertSessionHasErrors('offer');
        $this->actingAs($this->player())->delete("/community/offers/{$offer->id}")->assertNotFound();
    }

    // ---- starting and paying ---------------------------------------------------------------

    public function test_a_community_breeding_pays_the_owner_and_stores_the_offer(): void
    {
        $owner = $this->player('Olga');
        $offer = $this->offer($owner, BlobGender::Male, 25);
        $breeder = $this->player('Bruno', 100);
        $mine = $this->blob($breeder, BlobGender::Female);

        $session = $this->breeding()->startWithOffer($breeder, $mine, $offer);

        $this->assertSame(75, $this->coins($breeder));
        $this->assertSame(25, $this->coins($owner));
        $this->assertSame($offer->id, $session->offer_id);
        $this->assertSame(25, $session->fee_paid);
        $this->assertSame($breeder->id, $session->user_id);
        $this->assertSame($mine->id, $session->mother_id);
        $this->assertSame($offer->blob_id, $session->father_id);

        $paid = CoinTransaction::where('user_id', $breeder->id)->where('reason', CoinReason::CommunityFeePaid)->sole();
        $received = CoinTransaction::where('user_id', $owner->id)->where('reason', CoinReason::CommunityFeeReceived)->sole();
        $this->assertSame(-25, $paid->amount);
        $this->assertSame(75, $paid->balance_after);
        $this->assertSame(25, $received->amount);
        $this->assertSame(25, $received->balance_after);
    }

    public function test_the_gender_decides_which_parent_is_the_mother(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Female);
        $breeder = $this->player(coins: 50);
        $father = $this->blob($breeder, BlobGender::Male);

        $session = $this->breeding()->startWithOffer($breeder, $father, $offer);

        $this->assertSame($offer->blob_id, $session->mother_id);
        $this->assertSame($father->id, $session->father_id);
    }

    public function test_the_breeder_needs_enough_coins_and_nothing_changes_without(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male, 30);
        $breeder = $this->player(coins: 29);
        $mine = $this->blob($breeder, BlobGender::Female);

        $this->assertStartFails(BreedingException::NOT_ENOUGH_COINS, $breeder, $mine, $offer);

        $this->assertSame(0, BreedingSession::count());
        $this->assertSame(29, $this->coins($breeder));
        $this->assertSame(0, $this->coins($owner));
        $this->assertSame(0, CoinTransaction::where('reason', CoinReason::CommunityFeePaid)->count());
        $this->assertFalse($offer->blob->fresh()->isBreeding());
    }

    public function test_the_fee_is_paid_once_per_session(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male, 10);
        $breeder = $this->player(coins: 100);
        $mine = $this->blob($breeder, BlobGender::Female);
        $other = $this->blob($breeder, BlobGender::Female);

        $this->breeding()->startWithOffer($breeder, $mine, $offer);
        // A repeated request (double click): the Blob is already breeding, so nothing more is paid.
        $this->assertStartFails(BreedingException::ALREADY_BREEDING, $breeder, $other, $offer);
        // The same with another offer: the Breeding Box is busy, nothing is paid.
        $this->assertStartFails(BreedingException::BOX_BUSY, $breeder, $other, $this->offer($this->player(), BlobGender::Male, 5));

        $this->assertSame(90, $this->coins($breeder));
        $this->assertSame(10, $this->coins($owner));
        $this->assertSame(1, CoinTransaction::where('reason', CoinReason::CommunityFeePaid)->count());
        $this->assertSame(1, CoinTransaction::where('reason', CoinReason::CommunityFeeReceived)->count());
    }

    public function test_your_own_offer_is_refused(): void
    {
        $owner = $this->player(coins: 50);
        $offer = $this->offer($owner, BlobGender::Male);
        $this->assertStartFails(BreedingException::OWN_OFFER, $owner, $this->blob($owner, BlobGender::Female), $offer);
    }

    public function test_the_pair_must_be_one_female_and_one_male(): void
    {
        $offer = $this->offer($this->player(), BlobGender::Male);
        $breeder = $this->player(coins: 50);
        $this->assertStartFails(BreedingException::WRONG_GENDER, $breeder, $this->blob($breeder, BlobGender::Male), $offer);
        $this->assertSame(50, $this->coins($breeder));
    }

    public function test_your_own_blob_must_be_eligible_and_yours(): void
    {
        $offer = $this->offer($this->player(), BlobGender::Male);
        $breeder = $this->player(coins: 50);

        $this->assertStartFails(BreedingException::NOT_ADULT, $breeder, $this->blob($breeder, BlobGender::Female, 'P1D'), $offer);
        $this->assertStartFails(BreedingException::NOT_OWNER, $breeder, $this->blob($this->player(), BlobGender::Female), $offer);
    }

    public function test_a_withdrawn_offer_cannot_be_used(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $this->offers()->withdraw($owner, $offer);
        $breeder = $this->player(coins: 50);

        $this->assertStartFails(BreedingException::OFFER_UNAVAILABLE, $breeder, $this->blob($breeder, BlobGender::Female), $offer);
        $this->assertSame(50, $this->coins($breeder));
    }

    // ---- exclusive sessions and availability -----------------------------------------------

    public function test_a_blob_is_in_one_session_at_a_time_for_everybody(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $first = $this->player(coins: 50);
        $second = $this->player(coins: 50);
        $this->breeding()->startWithOffer($first, $this->blob($first, BlobGender::Female), $offer);

        // Another breeder cannot use it, and neither can its owner.
        $this->assertStartFails(BreedingException::ALREADY_BREEDING, $second, $this->blob($second, BlobGender::Female), $offer);
        try {
            $this->breeding()->start($owner, $this->blob($owner, BlobGender::Female), $offer->blob);
            $this->fail('Expected the owner to be refused');
        } catch (BreedingException $exception) {
            $this->assertSame(BreedingException::ALREADY_BREEDING, $exception->reason);
        }
        $this->assertSame(50, $this->coins($second));
        $this->assertSame(1, BreedingSession::count());
    }

    public function test_the_own_parent_of_the_breeder_stays_locked_until_collection(): void
    {
        $offer = $this->offer($this->player(), BlobGender::Male);
        $breeder = $this->player(coins: 50);
        $mine = $this->blob($breeder, BlobGender::Female);
        $this->breeding()->startWithOffer($breeder, $mine, $offer);

        $this->travelTo($this->now->addHour());

        $this->assertTrue($mine->fresh()->isBreeding());
        $this->assertFalse($offer->blob->fresh()->isBreeding());
    }

    public function test_the_community_parent_is_free_at_ends_at_even_without_collection(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $breeder = $this->player(coins: 50);
        $session = $this->breeding()->startWithOffer($breeder, $this->blob($breeder, BlobGender::Female), $offer);

        $this->travelTo($this->now->addMinutes(9)->addSeconds(59));
        $this->assertTrue($offer->blob->fresh()->isBreeding());
        $listed = $this->offers()->browse($this->player(), [])->first();
        $this->assertFalse($listed->availability['available']);
        $this->assertSame($session->ends_at->toIso8601String(), $listed->availability['availableAt']->toIso8601String());

        $this->travelTo($this->now->addMinutes(10));
        $this->assertFalse($offer->blob->fresh()->isBreeding());
        $this->assertTrue($this->offers()->browse($this->player(), [])->first()->availability['available']);
        $this->assertSame(BreedingSessionStatus::Active, $session->fresh()->status);

        // The owner can use the Blob for their own breeding, too.
        $this->breeding()->start($owner, $this->blob($owner, BlobGender::Female), $offer->blob);
    }

    public function test_collecting_an_older_session_never_releases_a_newer_lock(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $first = $this->player(coins: 50);
        $second = $this->player(coins: 50);
        $firstSession = $this->breeding()->startWithOffer($first, $this->blob($first, BlobGender::Female), $offer);

        // The first session ended but was not collected; a second breeder uses the Blob.
        $this->travelTo($this->now->addMinutes(11));
        $secondSession = $this->breeding()->startWithOffer($second, $this->blob($second, BlobGender::Female), $offer);

        $this->travelTo($this->now->addMinutes(12));
        $this->actingAs($first)->post("/breeding/{$firstSession->id}/collect")->assertSessionHasNoErrors();

        // Still locked by the newer session.
        $this->assertTrue($offer->blob->fresh()->isBreeding());
        $third = $this->player(coins: 50);
        $this->assertStartFails(BreedingException::ALREADY_BREEDING, $third, $this->blob($third, BlobGender::Female), $offer);

        // The older offspring is intact: it belongs to the first breeder and keeps its parents.
        $offspring = $firstSession->fresh()->offspring;
        $this->assertSame($first->id, $offspring->user_id);
        $this->assertSame($offer->blob_id, $offspring->father_id);
        $this->assertSame(BreedingSessionStatus::Active, $secondSession->fresh()->status);

        // The newer lock ends at its own ends_at.
        $this->travelTo($secondSession->ends_at->addSecond());
        $this->assertFalse($offer->blob->fresh()->isBreeding());
    }

    public function test_the_owner_is_free_to_move_after_the_session_ended(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $breeder = $this->player(coins: 50);
        $this->breeding()->startWithOffer($breeder, $this->blob($breeder, BlobGender::Female), $offer);
        $field = $owner->habitats()->where('type', HabitatType::OpenField)->firstOrFail();

        $this->offers()->withdraw($owner, $offer);
        $this->actingAs($owner)->post("/blobs/{$offer->blob_id}/move", ['habitat_id' => $field->id])->assertSessionHasErrors();

        $this->travelTo($this->now->addMinutes(10));
        $this->actingAs($owner)->post("/blobs/{$offer->blob_id}/move", ['habitat_id' => $field->id])->assertSessionHasNoErrors();
    }

    // ---- withdrawing, collecting, ownership ------------------------------------------------

    public function test_withdrawing_during_breeding_keeps_the_session_valid(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $breeder = $this->player(coins: 50);
        $session = $this->breeding()->startWithOffer($breeder, $this->blob($breeder, BlobGender::Female), $offer);

        $this->offers()->withdraw($owner, $offer);

        $this->assertNotNull($offer->fresh()->withdrawn_at);
        $this->assertSame(BreedingSessionStatus::Active, $session->fresh()->status);
        $this->actingAs($breeder)->get('/breeding')->assertInertia(fn (Assert $page) => $page
            ->where('session.community.fee', 20)->where('session.community.ownerName', $owner->name));

        $this->travelTo($this->now->addMinutes(10));
        $this->actingAs($breeder)->post("/breeding/{$session->id}/collect")->assertSessionHasNoErrors();
        $this->assertSame(BreedingSessionStatus::Collected, $session->fresh()->status);
    }

    public function test_the_offspring_belongs_to_the_breeder_and_only_the_breeder_is_rewarded(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male, 15);
        $breeder = $this->player(coins: 40);
        $mine = $this->blob($breeder, BlobGender::Female);
        $session = $this->breeding()->startWithOffer($breeder, $mine, $offer);
        $ownerBlobs = $owner->blobs()->count();
        $this->travelTo($this->now->addMinutes(10));

        $this->actingAs($breeder)->post("/breeding/{$session->id}/collect")
            ->assertRedirect('/breeding')->assertSessionHasNoErrors()->assertSessionHas('collected.coins', 10);

        $offspring = $session->fresh()->offspring;
        $this->assertSame($breeder->id, $offspring->user_id);
        $this->assertSame($this->nursery($breeder)->id, $offspring->habitat_id);
        $this->assertSame($mine->id, $offspring->mother_id);
        $this->assertSame($offer->blob_id, $offspring->father_id);
        $this->assertSame($ownerBlobs, $owner->blobs()->count());
        $this->assertSame($session->ends_at->toIso8601String(), $offspring->birthday->toIso8601String());

        // 40 - 15 fee + 10 reward; the owner has only the fee, no extra reward.
        $this->assertSame(35, $this->coins($breeder));
        $this->assertSame(15, $this->coins($owner));
        $this->assertSame(1, CoinTransaction::where('user_id', $breeder->id)->where('reason', CoinReason::BreedingReward)->count());
        $this->assertSame(0, CoinTransaction::where('user_id', $owner->id)->where('reason', CoinReason::BreedingReward)->count());
        $this->assertSame(1, CoinTransaction::where('user_id', $owner->id)->count());
    }

    public function test_only_the_breeder_can_collect(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $breeder = $this->player(coins: 50);
        $session = $this->breeding()->startWithOffer($breeder, $this->blob($breeder, BlobGender::Female), $offer);
        $this->travelTo($this->now->addMinutes(10));

        $this->actingAs($owner)->post("/breeding/{$session->id}/collect")->assertNotFound();
        $this->assertNull($session->fresh()->offspring_id);
    }

    public function test_repeated_collection_creates_one_blob_and_one_reward(): void
    {
        $offer = $this->offer($this->player(), BlobGender::Male, 10);
        $breeder = $this->player(coins: 50);
        $session = $this->breeding()->startWithOffer($breeder, $this->blob($breeder, BlobGender::Female), $offer);
        $this->travelTo($this->now->addMinutes(10));

        $this->actingAs($breeder)->post("/breeding/{$session->id}/collect")->assertSessionHasNoErrors();
        $this->actingAs($breeder)->post("/breeding/{$session->id}/collect")->assertSessionHasErrors('collect');

        $this->assertSame(1, Blob::where('father_id', $offer->blob_id)->count());
        $this->assertSame(50 - 10 + 10, $this->coins($breeder));
        $this->assertSame(1, CoinTransaction::where('reason', CoinReason::BreedingReward)->count());
    }

    public function test_a_full_nursery_rejects_collection_and_the_fee_stays_paid(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male, 10);
        $breeder = $this->player(coins: 50);
        $session = $this->breeding()->startWithOffer($breeder, $this->blob($breeder, BlobGender::Female), $offer);
        $nursery = $this->nursery($breeder);
        foreach (range(0, $nursery->capacity - 1) as $slot) {
            Blob::factory()->for($breeder, 'owner')->create(['birthday' => $this->now, 'habitat_id' => $nursery->id, 'slot' => $slot]);
        }
        $this->travelTo($this->now->addMinutes(10));

        $this->actingAs($breeder)->post("/breeding/{$session->id}/collect")->assertSessionHasErrors('collect');

        $this->assertSame(BreedingSessionStatus::Active, $session->fresh()->status);
        $this->assertNull($session->fresh()->offspring_id);
        $this->assertSame(40, $this->coins($breeder));
        $this->assertSame(10, $this->coins($owner));
        // The community parent is free anyway; the breeder's own parent waits for the collection.
        $this->assertFalse($offer->blob->fresh()->isBreeding());
        $this->assertTrue(Blob::find($session->mother_id)->isBreeding());

        // Once a slot is free the collection works.
        Blob::where('habitat_id', $nursery->id)->where('slot', 0)->delete();
        $this->actingAs($breeder)->post("/breeding/{$session->id}/collect")->assertSessionHasNoErrors();
        $this->assertSame(BreedingSessionStatus::Collected, $session->fresh()->status);
    }

    public function test_solo_breeding_is_unchanged(): void
    {
        $user = $this->player();
        $mother = $this->blob($user, BlobGender::Female);
        $father = $this->blob($user, BlobGender::Male);

        $session = $this->breeding()->start($user, $mother, $father);

        $this->assertNull($session->offer_id);
        $this->assertSame(0, $session->fee_paid);
        $this->assertSame(0, CoinTransaction::count());
        $this->travelTo($this->now->addMinutes(10));
        $this->assertTrue($mother->fresh()->isBreeding());
        $this->actingAs($user)->post("/breeding/{$session->id}/collect")->assertSessionHasNoErrors();
        $this->assertFalse($mother->fresh()->isBreeding());
        $this->assertSame(10, $this->coins($user));
    }

    // ---- statistics ------------------------------------------------------------------------

    public function test_personal_and_community_breeds_are_counted_per_blob(): void
    {
        $user = $this->player(coins: 100);
        $mother = $this->blob($user, BlobGender::Female);
        $father = $this->blob($user, BlobGender::Male);
        $this->assertSame(['personal' => 0, 'community' => 0, 'total' => 0], $mother->breedStats());

        $solo = $this->breeding()->start($user, $mother, $father);
        $this->assertSame(['personal' => 1, 'community' => 0, 'total' => 1], $mother->fresh()->breedStats());
        $this->assertSame(1, $father->fresh()->breedStats()['personal']);

        $this->travelTo($this->now->addMinutes(10));
        $this->actingAs($user)->post("/breeding/{$solo->id}/collect")->assertSessionHasNoErrors();
        // Collecting and repeating never count again.
        $this->actingAs($user)->post("/breeding/{$solo->id}/collect");
        $this->assertSame(1, $mother->fresh()->breedStats()['total']);

        $offer = $this->offer($this->player(), BlobGender::Male);
        $this->breeding()->startWithOffer($user, $mother->fresh(), $offer);

        // The breeder's own Blob gains a personal breed, the community Blob a community breed.
        $this->assertSame(['personal' => 2, 'community' => 0, 'total' => 2], $mother->fresh()->breedStats());
        $this->assertSame(['personal' => 0, 'community' => 1, 'total' => 1], $offer->blob->fresh()->breedStats());
    }

    public function test_failed_attempts_do_not_change_the_counts(): void
    {
        $offer = $this->offer($this->player(), BlobGender::Male, 50);
        $poor = $this->player(coins: 1);
        $mine = $this->blob($poor, BlobGender::Female);

        $this->assertStartFails(BreedingException::NOT_ENOUGH_COINS, $poor, $mine, $offer);
        $this->assertStartFails(BreedingException::WRONG_GENDER, $poor, $this->blob($poor, BlobGender::Male), $offer);

        $this->assertSame(0, $mine->fresh()->breedStats()['total']);
        $this->assertSame(0, $offer->blob->fresh()->breedStats()['total']);
    }

    public function test_statistics_survive_release_and_withdrawal_and_cover_old_history(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $breeder = $this->player(coins: 50);
        $this->breeding()->startWithOffer($breeder, $this->blob($breeder, BlobGender::Female), $offer);

        // History from before Milestone 10: a collected solo session written directly.
        $mother = $this->blob($owner, BlobGender::Female);
        BreedingSession::query()->create(SessionData::offspring() + [
            'user_id' => $owner->id, 'mother_id' => $mother->id, 'father_id' => $offer->blob_id,
            'started_at' => $this->now->subDay(), 'ends_at' => $this->now->subDay()->addMinutes(10),
            'collected_at' => $this->now->subHours(20), 'status' => BreedingSessionStatus::Collected,
        ]);

        $this->offers()->withdraw($owner, $offer);
        $this->travelTo($this->now->addMinutes(10));
        $this->actingAs($owner)->post("/blobs/{$offer->blob_id}/release")->assertSessionHasNoErrors();

        $blob = $offer->blob->fresh();
        $this->assertNotNull($blob->released_at);
        $this->assertSame(['personal' => 1, 'community' => 1, 'total' => 2], $blob->breedStats());
    }

    public function test_the_blobs_page_shows_the_statistics_and_the_offered_flag(): void
    {
        $owner = $this->player();
        $offer = $this->offer($owner, BlobGender::Male);
        $breeder = $this->player(coins: 50);
        $this->breeding()->startWithOffer($breeder, $this->blob($breeder, BlobGender::Female), $offer);

        $this->actingAs($owner)->get('/blobs')->assertInertia(fn (Assert $page) => $page
            ->where('blobs.0.personalBreedCount', 0)
            ->where('blobs.0.communityBreedCount', 1)
            ->where('blobs.0.totalBreedCount', 1)
            ->where('blobs.0.isOffered', true));
    }

    // ---- pages -----------------------------------------------------------------------------

    public function test_the_community_page_lists_only_other_players_offers_with_public_data(): void
    {
        $viewer = $this->player('Vera');
        $this->offer($viewer);
        $other = $this->player('Olaf');
        $offer = $this->offer($other, BlobGender::Female, 33);

        $response = $this->actingAs($viewer)->get('/community');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Community/Index')
            ->has('offers', 1)
            ->where('offers.0.id', $offer->id)
            ->where('offers.0.ownerName', 'Olaf')
            ->where('offers.0.fee', 33)
            ->where('offers.0.available', true)
            ->where('offers.0.blob.communityBreedCount', 0)
            ->has('myOffers', 1)
            ->where('limits.maxOffers', 3));
        $this->assertStringNotContainsString($other->email, $response->getContent());
    }

    public function test_the_community_list_filters_and_paginates(): void
    {
        $viewer = $this->player();
        $maleOffer = $this->offer($this->player('Anna Alpha'), BlobGender::Male);
        $femaleOffer = $this->offer($this->player('Berta Beta'), BlobGender::Female);
        $breeder = $this->player(coins: 50);
        $this->breeding()->startWithOffer($breeder, $this->blob($breeder, BlobGender::Female), $maleOffer);

        $ids = fn (array $query) => array_column(
            $this->actingAs($viewer)->get('/community?'.http_build_query($query))->viewData('page')['props']['offers'],
            'id',
        );

        $this->assertEqualsCanonicalizing([$maleOffer->id, $femaleOffer->id], $ids([]));
        $this->assertSame([$femaleOffer->id], array_values($ids(['gender' => 'female'])));
        $this->assertSame([$maleOffer->id], array_values($ids(['owner' => 'alpha'])));
        $this->assertSame([$maleOffer->id], array_values($ids(['min_community' => 1])));
        $this->assertEqualsCanonicalizing([$maleOffer->id, $femaleOffer->id], $ids(['min_community' => 0]));
        $this->assertSame([], $ids(['owner' => 'nobody']));
        $this->actingAs($viewer)->get('/community?gender=other')->assertSessionHasErrors('gender');

        // Twenty per page.
        foreach (range(1, 21) as $ignored) {
            $this->offer($this->player(), BlobGender::Male);
        }
        $this->actingAs($viewer)->get('/community')->assertInertia(fn (Assert $page) => $page
            ->has('offers', 20)->where('pagination.total', 23)->where('pagination.lastPage', 2));
        $this->actingAs($viewer)->get('/community?page=2')->assertInertia(fn (Assert $page) => $page
            ->has('offers', 3)->where('pagination.page', 2));
    }

    public function test_the_community_endpoints_publish_withdraw_and_breed(): void
    {
        $this->post('/community/offers', [])->assertRedirect('/login');

        $owner = $this->player();
        $blob = $this->blob($owner, BlobGender::Male);

        $this->actingAs($owner)->post('/community/offers', ['blob_id' => $blob->id, 'fee' => 12])->assertSessionHasNoErrors();
        $offer = BreedingOffer::sole();
        $this->assertSame(12, $offer->fee);
        $this->actingAs($owner)->post('/community/offers', ['blob_id' => $blob->id, 'fee' => 0])->assertSessionHasErrors('offer');
        $this->actingAs($owner)->post('/community/offers', ['blob_id' => $this->blob($this->player(), BlobGender::Male)->id, 'fee' => 5])->assertNotFound();

        $breeder = $this->player(coins: 20);
        $mine = $this->blob($breeder, BlobGender::Female);
        $this->actingAs($breeder)->post("/community/offers/{$offer->id}/breed", ['blob_id' => $mine->id])
            ->assertRedirect('/breeding')->assertSessionHasNoErrors();
        $this->assertSame(8, $this->coins($breeder));

        $this->actingAs($owner)->delete("/community/offers/{$offer->id}")->assertSessionHasNoErrors();
        $this->assertNotNull($offer->fresh()->withdrawn_at);
    }

    public function test_community_errors_follow_the_players_language(): void
    {
        $owner = User::factory()->create(['locale' => 'de']);
        app(StarterSetup::class)->createFor($owner);
        foreach (range(1, 3) as $ignored) {
            $this->offer($owner);
        }
        $blob = $this->blob($owner, BlobGender::Male);

        $this->actingAs($owner)->post('/community/offers', ['blob_id' => $blob->id, 'fee' => 5])
            ->assertSessionHasErrors(['offer' => 'Du kannst höchstens 3 aktive Angebote haben. Ziehe zuerst eines zurück.']);
    }
}
