<?php

namespace App\Services\Genetics;

use App\ValueObjects\BlobGenes;

/**
 * Combines the genes of two parents into the genes of an offspring (docs/game-design.md section 9).
 * Pure: no database, no HTTP, no clock. All randomness comes from the injected RandomSource.
 *
 * Draw order, one RandomSource::float() each unless noted. Scripted tests rely on this order:
 *  1. Color source: below 0.5 the mother supplies colorModel, colors and gloomColors, otherwise the father.
 *  2. For every inherited normal color, in order: ColorMutator draws (1, or 4 when it mutates).
 *  3. For every inherited gloom color, in order: ColorMutator draws.
 *  4. meshModel source (below 0.5 mother, otherwise father).
 *  5. meshMaterialModel source (below 0.5 mother, otherwise father).
 *  6. Size variation, uniform over the configured range.
 */
class GeneInheritance
{
    public function __construct(
        private readonly GeneticsSettings $settings,
        private readonly ColorMutator $colors,
        private readonly RandomSource $random,
    ) {}

    public function inherit(BlobGenes $mother, BlobGenes $father): BlobGenes
    {
        // The colors travel together with the color model: a gradient needs its own list of colors.
        $colorParent = $this->pickParent($mother, $father);
        $colors = array_map($this->colors->mutate(...), $colorParent->colors);
        $gloomColors = array_map($this->colors->mutate(...), $colorParent->gloomColors);

        $meshModel = $this->pickParent($mother, $father)->meshModel;
        $material = $this->pickParent($mother, $father)->meshMaterialModel;

        return new BlobGenes(
            $colorParent->colorModel,
            $colors,
            $gloomColors,
            $meshModel,
            $material,
            $this->size($mother->size, $father->size),
        );
    }

    /** Average of both parents, varied by +-sizeVariation, clamped to the allowed range. */
    public function size(float $motherSize, float $fatherSize): float
    {
        $average = ($motherSize + $fatherSize) / 2;
        $variation = Dice::between($this->random, -$this->settings->sizeVariation, $this->settings->sizeVariation);
        $size = $average * (1 + $variation);

        // Rounded to three decimals so stored sizes do not carry floating point noise.
        return round(min($this->settings->maxSize, max($this->settings->minSize, $size)), 3);
    }

    private function pickParent(BlobGenes $mother, BlobGenes $father): BlobGenes
    {
        return Dice::pick($this->random, [$mother, $father]);
    }
}
