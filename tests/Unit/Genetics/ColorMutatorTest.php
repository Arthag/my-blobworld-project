<?php

namespace Tests\Unit\Genetics;

use App\Services\Genetics\ColorConverter;
use App\Services\Genetics\ColorMutator;
use App\Services\Genetics\GeneticsSettings;
use App\Services\Genetics\Hsl;
use PHPUnit\Framework\TestCase;
use Tests\Support\SeededRandomSource;
use Tests\Support\SequenceRandomSource;

/**
 * Draw order of ColorMutator: mutation chance, then (only on success) hue, saturation, lightness.
 * A draw `d` becomes a shift of -range + 2 * range * d, so 0.5 means "no change" and 0.75 means +50% of the range.
 */
class ColorMutatorTest extends TestCase
{
    private const NO_CHANGE = 0.5;

    private const JUST_BELOW_ONE = 0.999999999;

    private function mutate(string $hex, array $draws, ?GeneticsSettings $settings = null): string
    {
        $random = new SequenceRandomSource($draws);
        $result = (new ColorMutator($settings ?? new GeneticsSettings, $random))->mutate($hex);
        $this->assertSame(0, $random->remaining(), 'Unexpected number of random draws.');

        return $result;
    }

    public function test_the_color_is_unchanged_when_the_mutation_chance_fails(): void
    {
        // 10% chance: only draws below 0.1 mutate. 0.1 itself and everything above does not.
        $this->assertSame('#4488ff', $this->mutate('#4488ff', [0.1]));
        $this->assertSame('#4488ff', $this->mutate('#4488ff', [0.9]));
        $this->assertSame('#4488ff', $this->mutate('#4488ff', [self::JUST_BELOW_ONE]));
    }

    public function test_an_unmutated_color_is_returned_exactly_as_given(): void
    {
        $this->assertSame('#4488FF', $this->mutate('#4488FF', [0.5]));
    }

    public function test_the_color_mutates_when_the_chance_succeeds(): void
    {
        // Hue +18 degrees (draw 0.75), saturation and lightness unchanged: red -> orange.
        $this->assertSame('#ff4d00', $this->mutate('#ff0000', [0.0999, 0.75, self::NO_CHANGE, self::NO_CHANGE]));
        $this->assertSame('#ff4d00', $this->mutate('#ff0000', [0.0, 0.75, self::NO_CHANGE, self::NO_CHANGE]));
    }

    public function test_a_mutation_with_zero_shifts_returns_the_same_color(): void
    {
        $this->assertSame('#4488ff', $this->mutate('#4488ff', [0.05, self::NO_CHANGE, self::NO_CHANGE, self::NO_CHANGE]));
    }

    public function test_hue_wraps_below_zero(): void
    {
        $base = ColorConverter::hslToHex(new Hsl(10, 100, 50));
        $baseHsl = ColorConverter::hexToHsl($base);

        // Draw 0 = -36 degrees: 10 - 36 = -26, which becomes about 334.
        $result = $this->mutate($base, [0.0, 0.0, self::NO_CHANGE, self::NO_CHANGE]);

        $this->assertSame(
            ColorConverter::hslToHex(new Hsl($baseHsl->hue - 36, $baseHsl->saturation, $baseHsl->lightness)),
            $result,
        );
        $this->assertEqualsWithDelta(334, ColorConverter::hexToHsl($result)->hue, 1.0);
    }

    public function test_hue_wraps_above_360(): void
    {
        $base = ColorConverter::hslToHex(new Hsl(350, 100, 50));
        $baseHsl = ColorConverter::hexToHsl($base);

        // A draw just below 1 is just below +36 degrees: 350 + 36 = 386, which becomes about 26.
        $result = $this->mutate($base, [0.0, self::JUST_BELOW_ONE, self::NO_CHANGE, self::NO_CHANGE]);

        $this->assertSame(
            ColorConverter::hslToHex(new Hsl($baseHsl->hue + 36, $baseHsl->saturation, $baseHsl->lightness)),
            $result,
        );
        $this->assertEqualsWithDelta(26, ColorConverter::hexToHsl($result)->hue, 1.0);
    }

    public function test_saturation_is_clamped_to_100(): void
    {
        $base = ColorConverter::hslToHex(new Hsl(200, 95, 50));
        $hsl = ColorConverter::hexToHsl($base);

        $result = $this->mutate($base, [0.0, self::NO_CHANGE, self::JUST_BELOW_ONE, self::NO_CHANGE]);

        $this->assertSame(ColorConverter::hslToHex(new Hsl($hsl->hue, 100, $hsl->lightness)), $result);
        $this->assertEqualsWithDelta(100, ColorConverter::hexToHsl($result)->saturation, 0.0001);
    }

    public function test_saturation_is_clamped_to_zero(): void
    {
        $base = ColorConverter::hslToHex(new Hsl(200, 5, 50));
        $hsl = ColorConverter::hexToHsl($base);

        $result = $this->mutate($base, [0.0, self::NO_CHANGE, 0.0, self::NO_CHANGE]);

        $this->assertSame(ColorConverter::hslToHex(new Hsl($hsl->hue, 0, $hsl->lightness)), $result);
        $this->assertEqualsWithDelta(0, ColorConverter::hexToHsl($result)->saturation, 0.0001);
    }

    public function test_lightness_is_clamped_to_the_full_range(): void
    {
        $this->assertSame('#ffffff', $this->mutate(ColorConverter::hslToHex(new Hsl(200, 80, 96)), [0.0, self::NO_CHANGE, self::NO_CHANGE, self::JUST_BELOW_ONE]));
        $this->assertSame('#000000', $this->mutate(ColorConverter::hslToHex(new Hsl(200, 80, 4)), [0.0, self::NO_CHANGE, self::NO_CHANGE, 0.0]));
    }

    public function test_saturation_and_lightness_move_by_at_most_ten_points(): void
    {
        $base = ColorConverter::hslToHex(new Hsl(120, 50, 50));
        $baseHsl = ColorConverter::hexToHsl($base);

        $up = ColorConverter::hexToHsl($this->mutate($base, [0.0, self::NO_CHANGE, self::JUST_BELOW_ONE, self::JUST_BELOW_ONE]));
        $down = ColorConverter::hexToHsl($this->mutate($base, [0.0, self::NO_CHANGE, 0.0, 0.0]));

        $this->assertEqualsWithDelta($baseHsl->saturation + 10, $up->saturation, 1.0);
        $this->assertEqualsWithDelta($baseHsl->lightness + 10, $up->lightness, 1.0);
        $this->assertEqualsWithDelta($baseHsl->saturation - 10, $down->saturation, 1.0);
        $this->assertEqualsWithDelta($baseHsl->lightness - 10, $down->lightness, 1.0);
    }

    public function test_the_ranges_come_from_the_settings(): void
    {
        // Hue range 90 instead of 36: draw 0.75 is +45 degrees. Red becomes chartreuse-ish green.
        $settings = new GeneticsSettings(hueRange: 90.0);

        $result = $this->mutate('#ff0000', [0.0, 0.75, self::NO_CHANGE, self::NO_CHANGE], $settings);

        $this->assertSame(ColorConverter::hslToHex(new Hsl(45, 100, 50)), $result);
    }

    public function test_the_mutation_chance_comes_from_the_settings(): void
    {
        $always = new GeneticsSettings(mutationChance: 1.0);
        $never = new GeneticsSettings(mutationChance: 0.0);

        $this->assertNotSame('#4488ff', $this->mutate('#4488ff', [self::JUST_BELOW_ONE, 0.0, 0.0, 0.0], $always));
        $this->assertSame('#4488ff', $this->mutate('#4488ff', [0.0], $never));
    }

    public function test_the_result_is_always_a_valid_hex_color(): void
    {
        $settings = new GeneticsSettings(mutationChance: 1.0);
        $random = new SeededRandomSource(2024);
        $mutator = new ColorMutator($settings, $random);
        $generator = new SeededRandomSource(7);

        for ($i = 0; $i < 2000; $i++) {
            $hex = sprintf('#%02x%02x%02x', (int) ($generator->float() * 256), (int) ($generator->float() * 256), (int) ($generator->float() * 256));
            $mutated = $mutator->mutate($hex);

            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $mutated, "Mutating {$hex} gave {$mutated}");
        }
    }

    public function test_the_extreme_draws_give_valid_colors(): void
    {
        foreach (['#000000', '#ffffff', '#ff0000', '#808080', '#0000ff'] as $hex) {
            foreach ([0.0, self::JUST_BELOW_ONE] as $extreme) {
                $mutated = $this->mutate($hex, [0.0, $extreme, $extreme, $extreme]);
                $this->assertTrue(ColorConverter::isValidHex($mutated), "{$hex} -> {$mutated}");
            }
        }
    }
}
