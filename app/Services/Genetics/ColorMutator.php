<?php

namespace App\Services\Genetics;

/**
 * Mutates one color.
 *
 * Draw order (so tests can script it): first the mutation chance. Only when it succeeds, three more
 * draws follow, in this order: hue shift, saturation shift, lightness shift.
 */
class ColorMutator
{
    public function __construct(
        private readonly GeneticsSettings $settings,
        private readonly RandomSource $random,
    ) {}

    /**
     * Returns the color unchanged (the very same string) when no mutation happens, otherwise a new
     * #rrggbb color with hue, saturation and lightness shifted within the configured ranges.
     */
    public function mutate(string $hex): string
    {
        if (! Dice::chance($this->random, $this->settings->mutationChance)) {
            return $hex;
        }

        $hsl = ColorConverter::hexToHsl($hex);
        $hueShift = Dice::between($this->random, -$this->settings->hueRange, $this->settings->hueRange);
        $saturationShift = Dice::between($this->random, -$this->settings->saturationRange, $this->settings->saturationRange);
        $lightnessShift = Dice::between($this->random, -$this->settings->lightnessRange, $this->settings->lightnessRange);

        // Hsl wraps the hue and clamps saturation and lightness.
        return ColorConverter::hslToHex(new Hsl(
            $hsl->hue + $hueShift,
            $hsl->saturation + $saturationShift,
            $hsl->lightness + $lightnessShift,
        ));
    }
}
