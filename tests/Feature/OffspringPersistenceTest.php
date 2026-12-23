<?php

namespace Tests\Feature;

use App\Enums\BlobGender;
use App\Models\Blob;
use App\Models\User;
use App\Services\Genetics\ColorMutator;
use App\Services\Genetics\GeneInheritance;
use App\Services\Genetics\GeneticsSettings;
use App\Services\Genetics\OffspringGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SequenceRandomSource;
use Tests\TestCase;

/** Shows that generated offspring fits the existing database structure (nothing new is needed for it). */
class OffspringPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function newborn(User $user, Blob $mother, Blob $father, float $genderDraw): Blob
    {
        $settings = new GeneticsSettings;
        $random = new SequenceRandomSource([0.1, 0.9, 0.9, 0.0, 0.0, 0.5, $genderDraw]);
        $generator = new OffspringGenerator(new GeneInheritance($settings, new ColorMutator($settings, $random), $random), $random);

        $offspring = $generator->generate(
            $mother->genes, $father->genes, $mother->id, $father->id,
            CarbonImmutable::parse('2026-06-01 12:10:00', 'UTC'),
        );

        return Blob::create([...$offspring->toAttributes(), 'user_id' => $user->id]);
    }

    public function test_offspring_can_be_stored_with_its_parents_in_the_existing_tables(): void
    {
        $user = User::factory()->create();
        $mother = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Female]);
        $father = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Male]);

        $child = $this->newborn($user, $mother, $father, 0.9)->fresh();

        $this->assertSame($mother->id, $child->mother_id);
        $this->assertSame($father->id, $child->father_id);
        $this->assertTrue($child->mother->is($mother));
        $this->assertTrue($child->father->is($father));
        $this->assertSame(BlobGender::Female, $child->gender);
        $this->assertSame('2026-06-01T12:10:00Z', $child->birthday->toIso8601ZuluString());
        $this->assertSame($mother->genes->colors, $child->genes->colors);
        $this->assertNull($child->name);
    }

    public function test_the_default_name_is_shown_in_the_players_language(): void
    {
        $user = User::factory()->create(['locale' => 'en']);
        $mother = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Female]);
        $father = Blob::factory()->for($user, 'owner')->create(['gender' => BlobGender::Male]);
        $girl = $this->newborn($user, $mother, $father, 0.9);
        $boy = $this->newborn($user, $mother, $father, 0.1);

        $this->actingAs($user)->get('/blobs')->assertInertia(fn (Assert $page) => $page
            ->where('blobs', fn ($blobs) => collect($blobs)->firstWhere('id', $girl->id)['name'] === 'Newborn female'
                && collect($blobs)->firstWhere('id', $boy->id)['name'] === 'Newborn male'));

        $user->update(['locale' => 'de']);
        $this->actingAs($user->fresh())->get('/blobs')->assertInertia(fn (Assert $page) => $page
            ->where('blobs', fn ($blobs) => collect($blobs)->firstWhere('id', $girl->id)['name'] === 'Neugeborenes Weibchen'
                && collect($blobs)->firstWhere('id', $boy->id)['name'] === 'Neugeborenes Männchen'));
    }

    public function test_a_blob_with_its_own_name_keeps_it(): void
    {
        $blob = Blob::factory()->create(['name' => 'Bluppy']);

        $this->assertSame('Bluppy', $blob->displayName());
    }

    public function test_every_default_name_has_a_german_translation(): void
    {
        $english = require lang_path('en/blobs.php');
        $german = require lang_path('de/blobs.php');

        $this->assertSame(array_keys($english['default_name']), array_keys($german['default_name']));
    }
}
