<?php

namespace App\Services\Genetics;

/**
 * A color as hue (degrees), saturation and lightness (percent). Always valid: the constructor wraps
 * the hue into [0, 360) and clamps saturation and lightness into [0, 100].
 */
final readonly class Hsl
{
    public float $hue;

    public float $saturation;

    public float $lightness;

    public function __construct(float $hue, float $saturation, float $lightness)
    {
        $this->hue = self::wrapHue($hue);
        $this->saturation = min(100.0, max(0.0, $saturation));
        $this->lightness = min(100.0, max(0.0, $lightness));
    }

    /** Wraps any angle into [0, 360): -36 becomes 324 and 396 becomes 36. */
    public static function wrapHue(float $degrees): float
    {
        $wrapped = fmod($degrees, 360.0);
        if ($wrapped < 0) {
            $wrapped += 360.0;
        }

        // fmod can leave a tiny negative number that rounds up to exactly 360 after the addition.
        return $wrapped >= 360.0 ? 0.0 : $wrapped;
    }
}
