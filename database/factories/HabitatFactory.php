<?php

namespace Database\Factories;

use App\Enums\HabitatType;
use App\Models\Habitat;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Habitat> */
class HabitatFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => HabitatType::BlobBox,
            'capacity' => config('blobworld.capacity.blob_box'),
            'position' => 1,
        ];
    }

    public function ofType(HabitatType $type, int $position = 1): static
    {
        return $this->state([
            'type' => $type,
            'capacity' => config('blobworld.capacity.'.$type->value),
            'position' => $position,
        ]);
    }
}
