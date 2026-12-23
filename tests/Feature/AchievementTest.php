<?php

namespace Tests\Feature;

use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use App\Enums\HabitatType;
use App\Models\Blob;
use App\Models\BreedingSession;
use App\Models\Habitat;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\Achievements\Achievement;
use App\Services\Achievements\AchievementService;
use App\Services\Breeding\BreedingService;
use App\Services\Breeding\CollectionResult;
use App\Services\Genetics\GeneInheritance;
use App\Services\Genetics\RandomSource;
use App\Services\Players\StarterSetup;
use App\ValueObjects\BlobGenes;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SequenceRandomSource;
use Tests\Support\SessionData;
use Tests\TestCase;

class AchievementTest extends TestCase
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

    private function service(): AchievementService
    {
        return app(AchievementService::class);
    }

    /** @return list<string> */
    private function keys(User $user): array
    {
        return UserAchievement::where('user_id', $user->id)->orderBy('id')->get()
            ->map(fn ($row) => $row->achievement->value)->all();
    }

    private function genesWithSize(float $size, ?BlobGenes $base = null): BlobGenes
    {
        $base ??= Blob::factory()->make()->genes;

        return BlobGenes::fromArray([...$base->toArray(), 'size' => $size]);
    }

    /** A collected offspring with the given inherited adult size, as stored by earlier milestones. */
    private function collectedOffspring(User $user, float $size = 1.0, bool $released = false): Blob
    {
        $parents = Blob::factory()->for($user, 'owner')->count(2)->create(['habitat_id' => null, 'slot' => null]);
        $offspring = Blob::factory()->for($user, 'owner')->create([
            'genes' => $this->genesWithSize($size),
            'mother_id' => $parents[0]->id, 'father_id' => $parents[1]->id,
            'habitat_id' => null, 'slot' => null,
            'released_at' => $released ? $this->now : null,
        ]);
        BreedingSession::query()->create(SessionData::offspring() + [
            'user_id' => $user->id, 'mother_id' => $parents[0]->id, 'father_id' => $parents[1]->id,
            'offspring_id' => $offspring->id, 'status' => BreedingSessionStatus::Collected,
            'started_at' => $this->now->subMinutes(10), 'ends_at' => $this->now, 'collected_at' => $this->now,
        ]);

        return $offspring;
    }

    private function collectedCount(User $user, int $count): void
    {
        foreach (range(1, $count) as $_) {
            $this->collectedOffspring($user);
        }
    }

    private function parentInOwnBox(User $user, BlobGender $gender): Blob
    {
        $box = Habitat::query()->create([
            'user_id' => $user->id, 'type' => HabitatType::BlobBox, 'capacity' => 1,
            'position' => $user->habitats()->where('type', HabitatType::BlobBox)->max('position') + 1,
        ]);

        return Blob::factory()->for($user, 'owner')->create([
            'gender' => $gender, 'birthday' => $this->now->subDays(9), 'habitat_id' => $box->id, 'slot' => 0,
        ]);
    }

    /** Runs the real breeding flow and returns the session that is ready to collect. */
    private function readySession(User $user): BreedingSession
    {
        $session = app(BreedingService::class)->start(
            $user, $this->parentInOwnBox($user, BlobGender::Female), $this->parentInOwnBox($user, BlobGender::Male),
        );
        $this->travelTo($session->ends_at);

        return $session;
    }

    // ---- through the real breeding flow ---------------------------------------------------------

    public function test_first_breed_unlocks_on_the_first_collected_offspring(): void
    {
        $user = $this->player();
        $this->assertSame([], $this->keys($user));

        $session = $this->readySession($user);
        $result = app(BreedingService::class)->collectWithResult($user, $session);

        $this->assertInstanceOf(CollectionResult::class, $result);
        $this->assertSame([Achievement::FirstBreed], $result->achievements);
        $this->assertSame(['first_breed'], $this->keys($user));
        $this->assertTrue($session->ends_at->equalTo(UserAchievement::where('user_id', $user->id)->sole()->unlocked_at));
    }

    public function test_the_collection_response_announces_the_new_achievement_once(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);

        $this->actingAs($user)->post("/breeding/{$session->id}/collect")
            ->assertSessionHas('collected.achievements.0', [
                'key' => 'first_breed', 'name' => 'First Breed',
                'description' => 'Successfully breed and collect your first offspring.', 'icon' => '🥚',
            ]);

        // A repeated request is refused: no new unlock, no extra progress.
        $this->actingAs($user)->post("/breeding/{$session->id}/collect")->assertSessionHasErrors('collect');
        $this->assertSame(['first_breed'], $this->keys($user));
        $this->assertSame(1, $this->service()->offspringCount($user));
    }

    public function test_a_failed_collection_unlocks_nothing(): void
    {
        $user = $this->player();
        $session = $this->readySession($user);
        $nursery = $user->habitats()->where('type', HabitatType::Nursery)->sole();
        foreach (range(0, $nursery->capacity - 1) as $slot) {
            Blob::factory()->for($user, 'owner')->create(['birthday' => $this->now, 'habitat_id' => $nursery->id, 'slot' => $slot]);
        }

        $this->actingAs($user)->post("/breeding/{$session->id}/collect")->assertSessionHasErrors('collect');

        $this->assertSame([], $this->keys($user));
        $this->assertSame(0, $this->service()->offspringCount($user));
    }

    public function test_an_uncollected_ready_session_counts_for_nothing(): void
    {
        $user = $this->player();
        $this->readySession($user);

        $this->assertSame(0, $this->service()->offspringCount($user));
        $this->assertSame([], $this->service()->evaluate($user));
    }

    // ---- size achievements ----------------------------------------------------------------------------

    public function test_huge_blob_needs_an_inherited_adult_size_of_2(): void
    {
        $user = $this->player();
        $this->collectedOffspring($user, 1.999);
        $this->assertNotContains(Achievement::HugeBlob, $this->service()->evaluate($user));

        $this->collectedOffspring($user, 2.0);

        $this->assertSame([Achievement::HugeBlob], $this->service()->evaluate($user));
        $this->assertContains('huge_blob', $this->keys($user));
    }

    public function test_small_blob_needs_an_inherited_adult_size_of_one_half(): void
    {
        $user = $this->player();
        $this->collectedOffspring($user, 0.501);
        $this->assertNotContains(Achievement::SmallBlob, $this->service()->evaluate($user));

        $this->collectedOffspring($user, 0.5);

        $this->assertSame([Achievement::SmallBlob], $this->service()->evaluate($user));
    }

    public function test_the_inherited_size_counts_whatever_the_growth_stage(): void
    {
        $user = $this->player();
        $baby = $this->collectedOffspring($user, 2.0);
        $baby->update(['birthday' => $this->now]);
        $this->assertSame(1.0, $baby->fresh()->visualSize());   // drawn at half size as a baby

        $this->service()->evaluate($user);

        $this->assertContains('huge_blob', $this->keys($user));
    }

    public function test_sizes_that_the_clamp_pushes_to_the_limits_unlock_the_size_achievements(): void
    {
        // The generator rounds to 3 decimals after clamping to [0.5, 2.0], so a Blob that reaches a limit
        // has exactly that size. +10% on two 2.0 parents and -10% on two 0.5 parents both end on a limit.
        $this->app->instance(RandomSource::class, new SequenceRandomSource([0.99999, 0.00001]));
        $inheritance = app(GeneInheritance::class);
        $this->assertSame(2.0, $inheritance->size(2.0, 2.0));
        $this->assertSame(0.5, $inheritance->size(0.5, 0.5));
    }

    public function test_masterbreeder_unlocks_at_100_and_not_at_99(): void
    {
        $user = $this->player();
        $this->collectedCount($user, 99);

        $this->assertNotContains(Achievement::Masterbreeder, $this->service()->evaluate($user));
        $this->assertNotContains('masterbreeder', $this->keys($user));

        $this->collectedOffspring($user);

        $this->assertSame([Achievement::Masterbreeder], $this->service()->evaluate($user));
        $this->assertContains('masterbreeder', $this->keys($user));
    }

    // ---- what counts ----------------------------------------------------------------------------------

    public function test_only_collected_sessions_count(): void
    {
        $user = $this->player();
        $parents = Blob::factory()->for($user, 'owner')->count(2)->create(['habitat_id' => null, 'slot' => null]);
        BreedingSession::query()->create(SessionData::offspring(2.0) + [
            'user_id' => $user->id, 'mother_id' => $parents[0]->id, 'father_id' => $parents[1]->id,
            'status' => BreedingSessionStatus::Cancelled, 'started_at' => $this->now->subHour(),
            'ends_at' => $this->now->subMinutes(50), 'collected_at' => null,
        ]);
        BreedingSession::query()->create(SessionData::offspring(2.0) + [
            'user_id' => $user->id, 'mother_id' => $parents[0]->id, 'father_id' => $parents[1]->id,
            'started_at' => $this->now->subHour(), 'ends_at' => $this->now->subMinutes(50),
        ]);

        $this->assertSame(0, $this->service()->offspringCount($user));
        $this->assertSame([], $this->service()->evaluate($user));
    }

    public function test_starter_blobs_are_not_bred_blobs(): void
    {
        $user = $this->player();
        Blob::factory()->for($user, 'owner')->count(5)->create(['genes' => $this->genesWithSize(2.0)]);

        $this->assertSame(0, $this->service()->offspringCount($user));
        $this->assertSame([], $this->service()->evaluate($user));
    }

    public function test_released_offspring_still_count_and_achievements_stay(): void
    {
        $user = $this->player();
        $offspring = $this->collectedOffspring($user, 2.0);
        $this->service()->evaluate($user);
        $this->assertContains('huge_blob', $this->keys($user));

        $offspring->update(['released_at' => $this->now, 'habitat_id' => null, 'slot' => null]);

        $this->assertSame(1, $this->service()->offspringCount($user));
        $this->assertSame([], $this->service()->evaluate($user));
        $this->assertContains('huge_blob', $this->keys($user));
        $this->assertSame(1, $this->service()->overview($user)->firstWhere('achievement', Achievement::FirstBreed)['current']);
    }

    public function test_offspring_released_before_the_first_evaluation_still_count(): void
    {
        $user = $this->player();
        $this->collectedOffspring($user, 0.5, released: true);

        $this->assertEqualsCanonicalizing([Achievement::SmallBlob, Achievement::FirstBreed], $this->service()->evaluate($user));
    }

    public function test_offspring_collected_before_this_feature_count_when_evaluated(): void
    {
        $user = $this->player();
        $this->collectedCount($user, 100);
        $this->assertSame([], $this->keys($user), 'nothing is unlocked until the service runs');

        $this->actingAs($user)->get('/achievements')->assertOk();

        $this->assertEqualsCanonicalizing(['first_breed', 'masterbreeder'], $this->keys($user));
    }

    // ---- uniqueness and permanence --------------------------------------------------------------------

    public function test_every_achievement_unlocks_only_once(): void
    {
        $user = $this->player();
        $this->collectedOffspring($user, 2.0);

        $first = $this->service()->evaluate($user);
        $second = $this->service()->evaluate($user);
        $this->service()->evaluate($user);

        $this->assertEqualsCanonicalizing([Achievement::HugeBlob, Achievement::FirstBreed], $first);
        $this->assertSame([], $second);
        $this->assertSame(2, UserAchievement::where('user_id', $user->id)->count());
    }

    public function test_the_unlock_time_is_stored_and_never_changes(): void
    {
        $user = $this->player();
        $this->collectedOffspring($user);
        $this->service()->evaluate($user);
        $unlockedAt = UserAchievement::where('user_id', $user->id)->sole()->unlocked_at;

        $this->travel(5)->days();
        $this->collectedOffspring($user);
        $this->service()->evaluate($user);

        $this->assertTrue($unlockedAt->equalTo(UserAchievement::where('user_id', $user->id)->sole()->unlocked_at));
    }

    public function test_the_database_refuses_a_duplicate_unlock(): void
    {
        $user = $this->player();
        UserAchievement::query()->create(['user_id' => $user->id, 'achievement' => Achievement::FirstBreed, 'unlocked_at' => now()]);

        $this->expectException(QueryException::class);
        UserAchievement::query()->create(['user_id' => $user->id, 'achievement' => Achievement::FirstBreed, 'unlocked_at' => now()]);
    }

    public function test_players_have_separate_achievements(): void
    {
        $a = $this->player();
        $b = $this->player();
        $this->collectedOffspring($a);
        $this->service()->evaluate($a);
        $this->service()->evaluate($b);

        $this->assertSame(['first_breed'], $this->keys($a));
        $this->assertSame([], $this->keys($b));
    }

    // ---- page -----------------------------------------------------------------------------------------

    public function test_the_page_lists_the_four_achievements_with_state_and_progress(): void
    {
        $user = $this->player();
        $this->collectedCount($user, 42);

        $this->actingAs($user)->get('/achievements')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Achievements/Index')
            ->has('achievements', 4)
            ->where('achievements.0.key', 'huge_blob')
            ->where('achievements.0.unlocked', false)
            ->where('achievements.0.progress', null)
            ->where('achievements.1.key', 'small_blob')
            ->where('achievements.2.key', 'first_breed')
            ->where('achievements.2.unlocked', true)
            ->where('achievements.2.unlockedAt', $this->now->toIso8601ZuluString())
            ->where('achievements.2.progress', ['current' => 1, 'target' => 1])
            ->where('achievements.3.key', 'masterbreeder')
            ->where('achievements.3.unlocked', false)
            ->where('achievements.3.unlockedAt', null)
            ->where('achievements.3.progress', ['current' => 42, 'target' => 100])
            ->where('achievements.3.name', 'Masterbreeder')
            ->where('achievements.3.icon', '🏆'));
    }

    public function test_progress_never_exceeds_the_target(): void
    {
        $user = $this->player();
        $this->collectedCount($user, 103);

        $this->actingAs($user)->get('/achievements')->assertInertia(fn (Assert $page) => $page
            ->where('achievements.3.progress', ['current' => 100, 'target' => 100])
            ->where('achievements.3.unlocked', true));
    }

    public function test_the_page_is_localized_and_needs_login(): void
    {
        $this->get('/achievements')->assertRedirect('/login');

        $this->actingAs($this->player('de'))->get('/achievements')->assertInertia(fn (Assert $page) => $page
            ->where('achievements.3.name', 'Meisterzüchter')
            ->where('achievements.0.name', 'Riesen-Blob'));
    }
}
