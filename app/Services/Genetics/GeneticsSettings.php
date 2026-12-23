<?php

namespace App\Services\Genetics;

use InvalidArgumentException;

/**
 * All tunable genetics numbers in one place. Built from config/blobworld.php (`genetics` and `size`),
 * so balancing never needs a code change. The services receive it by injection and never read config.
 */
final readonly class GeneticsSettings
{
    public function __construct(
        /** Chance, per inherited color, that it mutates. 0.10 means 10%. */
        public float $mutationChance = 0.10,
        /** A mutation shifts the hue by a random value in [-hueRange, +hueRange] degrees. */
        public float $hueRange = 36.0,
        /** ... the saturation by [-range, +range] percentage points. */
        public float $saturationRange = 10.0,
        /** ... the lightness by [-range, +range] percentage points. */
        public float $lightnessRange = 10.0,
        /** Relative size variation: 0.10 means the size is multiplied by 0.90 to 1.10. */
        public float $sizeVariation = 0.10,
        public float $minSize = 0.5,
        public float $maxSize = 2.0,
    ) {
        if ($mutationChance < 0 || $mutationChance > 1) {
            throw new InvalidArgumentException('The mutation chance must be between 0 and 1.');
        }
        if ($hueRange < 0 || $saturationRange < 0 || $lightnessRange < 0 || $sizeVariation < 0) {
            throw new InvalidArgumentException('Mutation ranges cannot be negative.');
        }
        if ($minSize <= 0 || $minSize > $maxSize) {
            throw new InvalidArgumentException('The size limits must satisfy 0 < min <= max.');
        }
    }

    public static function fromConfig(): self
    {
        return new self(
            mutationChance: (float) config('blobworld.genetics.mutation_chance'),
            hueRange: (float) config('blobworld.genetics.hue_range'),
            saturationRange: (float) config('blobworld.genetics.saturation_range'),
            lightnessRange: (float) config('blobworld.genetics.lightness_range'),
            sizeVariation: (float) config('blobworld.genetics.size_variation'),
            minSize: (float) config('blobworld.size.min'),
            maxSize: (float) config('blobworld.size.max'),
        );
    }
}
