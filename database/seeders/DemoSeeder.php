<?php

namespace Database\Seeders;

use App\Enums\BlobGender;
use App\Enums\ColorModel;
use App\Enums\HabitatType;
use App\Enums\MeshMaterialModel;
use App\Enums\MeshModel;
use App\Models\Blob;
use App\Models\User;
use App\Services\Players\StarterSetup;
use App\ValueObjects\BlobGenes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Local development data: one demo player with example Blobs in different habitats and growth stages.
 * Login: demo@blobworld.test / password. Never run in production (see DatabaseSeeder).
 */
class DemoSeeder extends Seeder
{
    public function run(StarterSetup $starterSetup): void
    {
        if (User::where('email', 'demo@blobworld.test')->exists()) {
            return;
        }

        DB::transaction(function () use ($starterSetup) {
            $user = User::create([
                'name' => 'Demo Player',
                'email' => 'demo@blobworld.test',
                'password' => 'password',
            ]);
            $starterSetup->createFor($user);

            $habitat = fn (HabitatType $type, int $position = 1) => $user->habitats()
                ->where('type', $type)->where('position', $position)->firstOrFail();

            $make = function (?string $name, BlobGender $gender, string $color, string $gloom, MeshMaterialModel $material, float $size, \DateTimeInterface $birthday, array $extra = []) use ($user) {
                return Blob::create([
                    'user_id' => $user->id,
                    'name' => $name,
                    'gender' => $gender,
                    'birthday' => $birthday,
                    'genes' => new BlobGenes(ColorModel::Unicolor, [$color], [$gloom], MeshModel::Round, $material, $size),
                    ...$extra,
                ]);
            };

            $box = fn (int $position) => $habitat(HabitatType::BlobBox, $position);
            $field = $habitat(HabitatType::OpenField);
            $nursery = $habitat(HabitatType::Nursery);

            // Original Blobs: no parents.
            $rosa = $make('Rosa', BlobGender::Female, '#ff7aa8', '#ff00cc', MeshMaterialModel::Shiny, 1.3, now()->subDays(20),
                ['habitat_id' => $box(1)->id, 'slot' => 0]);
            $sunny = $make('Sunny', BlobGender::Male, '#ffcc33', '#fff35c', MeshMaterialModel::Smooth, 0.7, now()->subDays(20),
                ['habitat_id' => $box(2)->id, 'slot' => 0]);
            $make('Bluppy', BlobGender::Female, '#4488ff', '#00ffff', MeshMaterialModel::Smooth, 1.0, now()->subDays(12),
                ['habitat_id' => $box(3)->id, 'slot' => 0]);
            $make('Moss', BlobGender::Male, '#6fae4f', '#b6ff3c', MeshMaterialModel::Barky, 1.6, now()->subDays(9),
                ['habitat_id' => $field->id, 'slot' => 0]);
            $make('Plum', BlobGender::Female, '#8e5bd1', '#c07bff', MeshMaterialModel::Shiny, 1.9, now()->subDays(5),
                ['habitat_id' => $field->id, 'slot' => 1]);

            // Offspring of Rosa and Sunny in the Nursery: one juvenile, one baby.
            $make(null, BlobGender::Female, '#ff9c4a', '#ffd23f', MeshMaterialModel::Smooth, 1.0, now()->subDays(2),
                ['habitat_id' => $nursery->id, 'slot' => 0, 'mother_id' => $rosa->id, 'father_id' => $sunny->id]);
            $make(null, BlobGender::Male, '#ff7aa8', '#ff00cc', MeshMaterialModel::Shiny, 1.0, now()->subHours(6),
                ['habitat_id' => $nursery->id, 'slot' => 1, 'mother_id' => $rosa->id, 'father_id' => $sunny->id]);
            // An adult that grew up in the Nursery and is ready to move out.
            $make('Pip', BlobGender::Male, '#5fd3b0', '#3dffa8', MeshMaterialModel::Shiny, 1.5, now()->subDays(4),
                ['habitat_id' => $nursery->id, 'slot' => 2, 'mother_id' => $rosa->id, 'father_id' => $sunny->id]);

            // A released Blob keeps its row, so descendants keep their ancestry. It is not shown to the player.
            $make('Ember', BlobGender::Male, '#e8643c', '#ff9a1f', MeshMaterialModel::Barky, 1.1, now()->subDays(30),
                ['released_at' => now()->subDays(1)]);
        });
    }
}
