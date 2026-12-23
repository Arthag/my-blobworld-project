<?php

namespace Tests\Feature;

use App\Enums\HabitatType;
use App\Models\Blob;
use App\Models\Habitat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BlobIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_only_the_players_own_active_blobs_with_habitats(): void
    {
        $user = User::factory()->create();
        $habitat = Habitat::factory()->for($user)->ofType(HabitatType::OpenField)->create();
        $mine = Blob::factory()->for($user, 'owner')->create(['name' => 'Mine', 'habitat_id' => $habitat->id, 'slot' => 0]);
        Blob::factory()->for($user, 'owner')->create(['name' => 'Released', 'released_at' => now()]);
        Blob::factory()->create(['name' => 'Someone Else']);

        $this->actingAs($user)->get('/blobs')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Blobs/Index')
            ->has('blobs', 1)
            ->where('blobs.0.id', $mine->id)
            ->where('blobs.0.habitatId', $habitat->id)
            ->where('blobs.0.slot', 0)
            ->where('blobs.0.growthStage', 'adult')
            ->where('blobs.0.motherId', null)
            ->has('blobs.0.genes.colors.0')
            ->has('habitats', 1)
            ->where('habitats.0.type', 'open_field')
            ->where('habitats.0.capacity', 10)
            ->where('habitats.0.occupied', 1));
    }

    public function test_birthday_is_sent_as_utc_iso_8601(): void
    {
        $user = User::factory()->create();
        Blob::factory()->for($user, 'owner')->bornAt(now()->setDate(2026, 3, 4)->setTime(12, 30, 15))->create();

        $this->actingAs($user)->get('/blobs')->assertInertia(fn (Assert $page) => $page
            ->where('blobs.0.birthday', '2026-03-04T12:30:15Z'));
    }
}
