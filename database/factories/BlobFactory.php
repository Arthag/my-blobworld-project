<?php

namespace Database\Factories;

use App\Enums\BlobGender;
use App\Enums\ColorModel;
use App\Enums\MeshMaterialModel;
use App\Enums\MeshModel;
use App\Models\Blob;
use App\Models\User;
use App\ValueObjects\BlobGenes;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Blob> */
class BlobFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->firstName(),
            'gender' => fake()->randomElement(BlobGender::cases()),
            'birthday' => now()->subDays(10),
            'genes' => new BlobGenes(
                ColorModel::Unicolor,
                [sprintf('#%06x', fake()->numberBetween(0, 0xFFFFFF))],
                [sprintf('#%06x', fake()->numberBetween(0, 0xFFFFFF))],
                MeshModel::Round,
                fake()->randomElement(MeshMaterialModel::cases()),
                fake()->randomFloat(2, 0.5, 2.0),
            ),
        ];
    }

    public function bornAt(\DateTimeInterface $birthday): static
    {
        return $this->state(['birthday' => $birthday]);
    }
}
