<?php

namespace Tests\Feature;

use App\Enums\BlobGender;
use App\Enums\BreedingSessionStatus;
use App\Models\Blob;
use App\Models\BreedingSession;
use App\Models\Habitat;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\SessionData;
use Tests\TestCase;

/**
 * Checks the guarantees the database itself gives (docs/decisions.md 3.1.1).
 * The one thing it cannot guarantee, slot < capacity, belongs to the Milestone 4 habitat service.
 */
class BlobSchemaTest extends TestCase
{
    use RefreshDatabase;

    /** Asserts the database refuses the change. A savepoint keeps the test transaction usable. */
    private function assertRejected(callable $change): void
    {
        try {
            DB::transaction($change);
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The database accepted a change that it should refuse.');
    }

    public function test_genes_round_trip_through_jsonb(): void
    {
        $blob = Blob::factory()->create();

        $reloaded = Blob::find($blob->id);
        $this->assertEquals($blob->genes, $reloaded->genes);
        $this->assertSame('jsonb', DB::selectOne("select data_type from information_schema.columns where table_name = 'blobs' and column_name = 'genes'")->data_type);
    }

    public function test_two_blobs_cannot_share_a_slot(): void
    {
        $user = User::factory()->create();
        $box = Habitat::factory()->for($user)->create();
        Blob::factory()->for($user, 'owner')->create(['habitat_id' => $box->id, 'slot' => 0]);

        $this->assertRejected(fn () => Blob::factory()->for($user, 'owner')->create(['habitat_id' => $box->id, 'slot' => 0]));
    }

    public function test_unplaced_blobs_do_not_collide(): void
    {
        $user = User::factory()->create();
        Blob::factory()->count(3)->for($user, 'owner')->create();

        $this->assertSame(3, $user->blobs()->whereNull('habitat_id')->count());
    }

    public function test_a_blob_cannot_be_placed_in_another_players_habitat(): void
    {
        $other = Habitat::factory()->create();

        $this->assertRejected(fn () => Blob::factory()->create(['habitat_id' => $other->id, 'slot' => 0]));
    }

    public function test_habitat_and_slot_must_be_set_together(): void
    {
        $user = User::factory()->create();
        $box = Habitat::factory()->for($user)->create();

        $this->assertRejected(fn () => Blob::factory()->for($user, 'owner')->create(['habitat_id' => $box->id, 'slot' => null]));
        $this->assertRejected(fn () => Blob::factory()->for($user, 'owner')->create(['habitat_id' => null, 'slot' => 0]));
    }

    public function test_a_released_blob_cannot_stay_in_a_habitat(): void
    {
        $user = User::factory()->create();
        $box = Habitat::factory()->for($user)->create();

        $this->assertRejected(fn () => Blob::factory()->for($user, 'owner')
            ->create(['habitat_id' => $box->id, 'slot' => 0, 'released_at' => now()]));
    }

    public function test_habitats_need_a_valid_type_and_capacity(): void
    {
        $user = User::factory()->create();

        $this->assertRejected(fn () => DB::table('habitats')->insert([
            'user_id' => $user->id, 'type' => 'breeding_box', 'capacity' => 2, 'position' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]));
        $this->assertRejected(fn () => Habitat::factory()->for($user)->create(['capacity' => 0]));
    }

    public function test_parentage_references_existing_blobs_and_survives_release(): void
    {
        $user = User::factory()->create();
        $mother = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Female]);
        $father = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Male]);
        $child = Blob::factory()->for($user, 'owner')->create(['mother_id' => $mother->id, 'father_id' => $father->id]);

        $mother->update(['released_at' => now()]);

        $this->assertTrue($child->fresh()->mother->isReleased());
        $this->assertSame($father->id, $child->fresh()->father->id);
        $this->assertNull($mother->fresh()->mother_id);

        $this->assertRejected(fn () => Blob::factory()->create(['mother_id' => 999999]));
        $this->assertRejected(fn () => DB::table('blobs')->where('id', $mother->id)->delete());
    }

    public function test_a_blob_cannot_be_its_own_parent(): void
    {
        $blob = Blob::factory()->create();

        $this->assertRejected(fn () => $blob->update(['mother_id' => $blob->id]));
    }

    public function test_genes_must_be_a_json_object(): void
    {
        $blob = Blob::factory()->create();

        $this->assertRejected(fn () => DB::table('blobs')->where('id', $blob->id)->update(['genes' => '[1,2]']));
    }

    public function test_breeding_session_has_two_distinct_parents_and_a_valid_time_range(): void
    {
        $user = User::factory()->create();
        $mother = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Female]);
        $father = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Male]);
        $start = CarbonImmutable::parse('2026-06-01 12:00:00', 'UTC');

        $session = BreedingSession::create(SessionData::offspring() + [
            'user_id' => $user->id, 'mother_id' => $mother->id, 'father_id' => $father->id,
            'started_at' => $start, 'ends_at' => $start->addMinutes(10),
        ]);
        $this->assertSame(BreedingSessionStatus::Active, $session->fresh()->status);

        $this->assertRejected(fn () => BreedingSession::create(SessionData::offspring() + [
            'user_id' => $user->id, 'mother_id' => $mother->id, 'father_id' => $mother->id,
            'started_at' => $start, 'ends_at' => $start->addMinutes(10),
        ]));
        $this->assertRejected(fn () => BreedingSession::create(SessionData::offspring() + [
            'user_id' => $user->id, 'mother_id' => $mother->id, 'father_id' => $father->id,
            'started_at' => $start, 'ends_at' => $start,
        ]));
        $this->assertRejected(fn () => BreedingSession::create(SessionData::offspring() + [
            'user_id' => $user->id, 'mother_id' => $mother->id, 'father_id' => null,
            'started_at' => $start, 'ends_at' => $start->addMinutes(10),
        ]));
    }

    public function test_breeding_session_readiness_is_derived_from_the_clock(): void
    {
        $start = CarbonImmutable::parse('2026-06-01 12:00:00', 'UTC');
        $session = new BreedingSession([
            'started_at' => $start, 'ends_at' => $start->addMinutes(10), 'status' => BreedingSessionStatus::Active,
        ]);

        $this->assertFalse($session->isReady($start->addMinutes(9)));
        $this->assertTrue($session->isReady($start->addMinutes(10)));

        $session->status = BreedingSessionStatus::Collected;
        $this->assertFalse($session->isReady($start->addMinutes(11)));
    }

    public function test_collected_status_needs_a_collection_time(): void
    {
        $user = User::factory()->create();
        $mother = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Female]);
        $father = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Male]);
        $start = CarbonImmutable::parse('2026-06-01 12:00:00', 'UTC');

        $this->assertRejected(fn () => BreedingSession::create(SessionData::offspring() + [
            'user_id' => $user->id, 'mother_id' => $mother->id, 'father_id' => $father->id,
            'started_at' => $start, 'ends_at' => $start->addMinutes(10),
            'status' => BreedingSessionStatus::Collected,
        ]));
    }
}
