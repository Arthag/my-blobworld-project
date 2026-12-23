<?php

namespace Tests\Feature;

use App\Enums\HabitatType;
use App\Models\Blob;
use App\Models\Habitat;
use App\Models\User;
use App\Services\Players\StarterSetup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HabitatPagesTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/boxes')->assertRedirect('/login');
        $this->get('/field')->assertRedirect('/login');
        $this->post('/blobs/1/move', ['habitat_id' => 1])->assertRedirect('/login');
    }

    public function test_boxes_page_lists_the_boxes_and_their_blobs(): void
    {
        $user = $this->player();
        $box = $this->habitatOf($user, HabitatType::BlobBox, 2);
        $inBox = Blob::factory()->for($user, 'owner')->create(['habitat_id' => $box->id, 'slot' => 0]);
        $inField = Blob::factory()->for($user, 'owner')->create([
            'habitat_id' => $this->habitatOf($user, HabitatType::OpenField)->id, 'slot' => 0,
        ]);

        $this->actingAs($user)->get('/boxes')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Habitats/Boxes')
            ->has('habitats', 5)
            ->has('blobs', 1)
            ->where('blobs.0.id', $inBox->id)
            ->where('blobs.0.lockReason', null)
            ->where('blobs.0.isBreeding', false));

        $this->actingAs($user)->get('/field')->assertInertia(fn (Assert $page) => $page
            ->component('Habitats/Field')
            ->has('blobs', 1)
            ->where('blobs.0.id', $inField->id));
    }

    public function test_a_player_can_move_a_blob_to_a_free_box(): void
    {
        $user = $this->player();
        $blob = Blob::factory()->for($user, 'owner')->create();
        $box = $this->habitatOf($user, HabitatType::BlobBox);

        $this->actingAs($user)->from('/field')->post("/blobs/{$blob->id}/move", ['habitat_id' => $box->id])
            ->assertRedirect('/field')
            ->assertSessionHasNoErrors();

        $this->assertSame($box->id, $blob->fresh()->habitat_id);
        $this->assertSame(0, $blob->fresh()->slot);
    }

    public function test_moving_into_a_full_habitat_returns_an_error(): void
    {
        $user = $this->player();
        $box = $this->habitatOf($user, HabitatType::BlobBox);
        Blob::factory()->for($user, 'owner')->create(['habitat_id' => $box->id, 'slot' => 0]);
        $visitor = Blob::factory()->for($user, 'owner')->create();

        $this->actingAs($user)->post("/blobs/{$visitor->id}/move", ['habitat_id' => $box->id])
            ->assertSessionHasErrors(['habitat_id' => 'That habitat is full.']);

        $this->assertNull($visitor->fresh()->habitat_id);
    }

    public function test_error_messages_follow_the_players_language(): void
    {
        $user = $this->player('de');
        $box = $this->habitatOf($user, HabitatType::BlobBox);
        Blob::factory()->for($user, 'owner')->create(['habitat_id' => $box->id, 'slot' => 0]);
        $visitor = Blob::factory()->for($user, 'owner')->create();

        $this->actingAs($user)->post("/blobs/{$visitor->id}/move", ['habitat_id' => $box->id])
            ->assertSessionHasErrors(['habitat_id' => 'Dieser Lebensraum ist voll.']);
    }

    public function test_other_players_blobs_and_habitats_are_not_found(): void
    {
        $user = $this->player();
        $other = $this->player();
        $mine = Blob::factory()->for($user, 'owner')->create();
        $theirs = Blob::factory()->for($other, 'owner')->create();
        $theirBox = $this->habitatOf($other, HabitatType::BlobBox);
        $myBox = $this->habitatOf($user, HabitatType::BlobBox);

        $this->actingAs($user)->post("/blobs/{$theirs->id}/move", ['habitat_id' => $myBox->id])->assertNotFound();
        $this->actingAs($user)->post("/blobs/{$mine->id}/move", ['habitat_id' => $theirBox->id])->assertNotFound();

        $this->assertNull($mine->fresh()->habitat_id);
        $this->assertNull($theirs->fresh()->habitat_id);
    }

    public function test_the_move_endpoint_validates_its_input(): void
    {
        $user = $this->player();
        $blob = Blob::factory()->for($user, 'owner')->create();

        $this->actingAs($user)->post("/blobs/{$blob->id}/move", [])->assertSessionHasErrors('habitat_id');
        $this->actingAs($user)->post("/blobs/{$blob->id}/move", ['habitat_id' => 999999])->assertNotFound();
    }
}
