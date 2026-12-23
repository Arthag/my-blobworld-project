<?php

namespace App\Services\Players;

use App\Enums\HabitatType;
use App\Models\User;

/**
 * Creates the habitats a new player starts with (docs/game-design.md section 2).
 * Quantities and capacities come from config/blobworld.php. New players receive no Blobs:
 * how many they should get is an open design question.
 */
class StarterSetup
{
    public function createFor(User $user): void
    {
        $quantities = [
            [HabitatType::BlobBox, (int) config('blobworld.starter.blob_boxes')],
            [HabitatType::Nursery, (int) config('blobworld.starter.nurseries')],
            [HabitatType::OpenField, (int) config('blobworld.starter.open_fields')],
        ];

        foreach ($quantities as [$type, $count]) {
            for ($position = 1; $position <= $count; $position++) {
                $user->habitats()->create([
                    'type' => $type,
                    'capacity' => (int) config('blobworld.capacity.'.$type->value),
                    'position' => $position,
                ]);
            }
        }
    }
}
