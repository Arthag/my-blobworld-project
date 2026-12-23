<?php

namespace App\Services\Genetics;

use InvalidArgumentException;

/**
 * Converts between the stored #rrggbb strings and HSL, the representation used for mutations.
 * HSL values are not rounded, so hex -> HSL -> hex returns the original color exactly.
 */
final class ColorConverter
{
    public static function isValidHex(string $hex): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $hex);
    }

    public static function hexToHsl(string $hex): Hsl
    {
        if (! self::isValidHex($hex)) {
            throw new InvalidArgumentException("Not a #rrggbb color: {$hex}");
        }

        [$red, $green, $blue] = array_map(
            fn (string $channel) => hexdec($channel) / 255,
            str_split(substr($hex, 1), 2),
        );

        $max = max($red, $green, $blue);
        $min = min($red, $green, $blue);
        $lightness = ($max + $min) / 2;
        $delta = $max - $min;

        // Grays have no hue and no saturation. Hue 0 (red) is the convention for them.
        if ($delta == 0.0) {
            return new Hsl(0.0, 0.0, $lightness * 100);
        }

        $saturation = $delta / (1 - abs(2 * $lightness - 1));
        $hue = match (true) {
            $max === $red => 60 * fmod(($green - $blue) / $delta, 6),
            $max === $green => 60 * (($blue - $red) / $delta + 2),
            default => 60 * (($red - $green) / $delta + 4),
        };

        return new Hsl($hue, $saturation * 100, $lightness * 100);
    }

    public static function hslToHex(Hsl $hsl): string
    {
        $saturation = $hsl->saturation / 100;
        $lightness = $hsl->lightness / 100;

        $chroma = (1 - abs(2 * $lightness - 1)) * $saturation;
        $sector = $hsl->hue / 60;
        $second = $chroma * (1 - abs(fmod($sector, 2) - 1));
        $offset = $lightness - $chroma / 2;

        [$red, $green, $blue] = match ((int) floor($sector)) {
            0 => [$chroma, $second, 0.0],
            1 => [$second, $chroma, 0.0],
            2 => [0.0, $chroma, $second],
            3 => [0.0, $second, $chroma],
            4 => [$second, 0.0, $chroma],
            default => [$chroma, 0.0, $second],
        };

        $channel = fn (float $value): int => min(255, max(0, (int) round(($value + $offset) * 255)));

        return sprintf('#%02x%02x%02x', $channel($red), $channel($green), $channel($blue));
    }
}
