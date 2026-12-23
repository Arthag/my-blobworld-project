<?php

namespace Tests\Feature;

use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use App\Enums\HabitatType;
use App\Exceptions\BlobMoveException;
use App\Models\Blob;
use App\Models\BreedingSession;
use App\Models\Habitat;
use App\Models\User;
use App\Services\Habitats\HabitatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SessionData;
use Tests\TestCase;

class HabitatServiceTest extends TestCase
{
    use RefreshDatabase;

    private HabitatService $service;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(HabitatService::class);
        $this->user = User::factory()->create();
    }

    private function habitat(HabitatType $type, int $position = 1, ?User $owner = null): Habitat
    {
        return Habitat::factory()->for($owner ?? $this->user)->ofType($type, $position)->create();
    }

    private function blob(array $attributes = [], ?User $owner = null): Blob
    {
        return Blob::factory()->for($owner ?? $this->user, 'owner')->create($attributes);
    }

    private function assertMoveFails(string $reason, Blob $blob, Habitat $target): void
    {
        try {
            $this->service->move($blob, $target);
        } catch (BlobMoveException $exception) {
            $this->assertSame($reason, $exception->reason);

            return;
        }

        $this->fail("Expected the move to fail with '{$reason}'.");
    }

    public function test_it_moves_a_blob_into_the_lowest_free_slot(): void
    {
        $field = $this->habitat(HabitatType::OpenField);
        $first = $this->blob();
        $second = $this->blob();

        $this->service->move($first, $field);
        $this->service->move($second, $field);

        $this->assertSame(0, $first->fresh()->slot);
        $this->assertSame(1, $second->fresh()->slot);
        $this->assertSame($field->id, $second->fresh()->habitat_id);
    }

    public function test_a_freed_slot_is_reused(): void
    {
        $field = $this->habitat(HabitatType::OpenField);
        $box = $this->habitat(HabitatType::BlobBox);
        $blobs = [$this->blob(), $this->blob(), $this->blob()];
        foreach ($blobs as $blob) {
            $this->service->move($blob, $field);
        }

        $this->service->move($blobs[1], $box);
        $newcomer = $this->blob();
        $this->service->move($newcomer, $field);

        $this->assertSame(1, $newcomer->fresh()->slot);
    }

    public function test_an_occupied_blob_box_is_unavailable(): void
    {
        $box = $this->habitat(HabitatType::BlobBox);
        $resident = $this->blob();
        $this->service->move($resident, $box);

        $visitor = $this->blob();
        $this->assertMoveFails(BlobMoveException::HABITAT_FULL, $visitor, $box);

        $this->assertNull($visitor->fresh()->habitat_id);
        $this->assertSame($box->id, $resident->fresh()->habitat_id);
    }

    public function test_the_open_field_holds_exactly_its_capacity(): void
    {
        $field = $this->habitat(HabitatType::OpenField);
        $this->assertSame(10, $field->capacity);

        for ($i = 0; $i < 10; $i++) {
            $this->service->move($this->blob(), $field);
        }
        $this->assertMoveFails(BlobMoveException::HABITAT_FULL, $this->blob(), $field);

        $this->assertSame(10, $field->blobs()->count());
        $this->assertSame(range(0, 9), $field->blobs()->orderBy('slot')->pluck('slot')->all());
    }

    public function test_capacity_follows_the_habitat_row_so_it_can_grow_later(): void
    {
        $field = $this->habitat(HabitatType::OpenField);
        $field->update(['capacity' => 11]);

        for ($i = 0; $i < 11; $i++) {
            $this->service->move($this->blob(), $field);
        }

        $this->assertSame(11, $field->blobs()->count());
    }

    public function test_moving_within_the_same_habitat_changes_nothing(): void
    {
        $field = $this->habitat(HabitatType::OpenField);
        $blob = $this->blob();
        $this->service->move($blob, $field);
        $this->service->move($this->blob(), $field);

        $this->service->move($blob, $field);

        $this->assertSame(0, $blob->fresh()->slot);
    }

    public function test_a_blob_cannot_move_into_another_players_habitat(): void
    {
        $other = User::factory()->create();
        $foreignBox = $this->habitat(HabitatType::BlobBox, 1, $other);

        $this->assertMoveFails(BlobMoveException::NOT_OWNER, $this->blob(), $foreignBox);
    }

    public function test_players_cannot_move_blobs_into_the_nursery(): void
    {
        $nursery = $this->habitat(HabitatType::Nursery);

        $this->assertMoveFails(BlobMoveException::INVALID_TARGET, $this->blob(), $nursery);
    }

    public function test_nursery_blobs_may_leave_only_as_adults(): void
    {
        $nursery = $this->habitat(HabitatType::Nursery);
        $box = $this->habitat(HabitatType::BlobBox);
        $baby = $this->blob(['birthday' => now()->subHours(5), 'habitat_id' => $nursery->id, 'slot' => 0]);
        $juvenile = $this->blob(['birthday' => now()->subDays(2), 'habitat_id' => $nursery->id, 'slot' => 1]);
        $adult = $this->blob(['birthday' => now()->subDays(4), 'habitat_id' => $nursery->id, 'slot' => 2]);

        $this->assertMoveFails(BlobMoveException::NURSERY_NOT_ADULT, $baby, $box);
        $this->assertMoveFails(BlobMoveException::NURSERY_NOT_ADULT, $juvenile, $box);
        $this->service->move($adult, $box);

        $this->assertSame($box->id, $adult->fresh()->habitat_id);
        $this->assertSame($nursery->id, $baby->fresh()->habitat_id);
    }

    public function test_blobs_in_an_active_breeding_session_cannot_move(): void
    {
        $box = $this->habitat(HabitatType::BlobBox);
        $mother = $this->blob(['gender' => BlobGender::Female]);
        $father = $this->blob(['gender' => BlobGender::Male]);
        $session = BreedingSession::create(SessionData::offspring() + [
            'user_id' => $this->user->id, 'mother_id' => $mother->id, 'father_id' => $father->id,
            'started_at' => now(), 'ends_at' => now()->addMinutes(10),
        ]);

        $this->assertMoveFails(BlobMoveException::BREEDING, $mother, $box);
        $this->assertMoveFails(BlobMoveException::BREEDING, $father, $box);
        $this->assertSame(BlobMoveException::BREEDING, $this->service->lockReason($mother));

        $session->update(['status' => BreedingSessionStatus::Collected, 'collected_at' => now()]);

        $this->assertNull($this->service->lockReason($mother->fresh()));
        $this->service->move($mother, $box);
        $this->assertSame($box->id, $mother->fresh()->habitat_id);
    }

    public function test_released_blobs_cannot_move(): void
    {
        $blob = $this->blob(['released_at' => now()]);

        $this->assertMoveFails(BlobMoveException::RELEASED, $blob, $this->habitat(HabitatType::BlobBox));
    }

    public function test_listing_breeding_state_needs_no_query_per_blob(): void
    {
        $this->blob();
        $this->blob();
        $this->blob();

        \DB::enableQueryLog();
        $blobs = $this->user->blobs()->withBreedingState()->get();
        $blobs->each->isBreeding();

        $this->assertCount(1, \DB::getQueryLog());
    }
}
