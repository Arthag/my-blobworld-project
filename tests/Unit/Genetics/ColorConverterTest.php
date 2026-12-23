<?php

namespace Tests\Unit\Genetics;

use App\Services\Genetics\ColorConverter;
use App\Services\Genetics\Hsl;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ColorConverterTest extends TestCase
{
    /** @return array<string, array{string, float, float, float}> */
    public static function knownColors(): array
    {
        return [
            'red' => ['#ff0000', 0, 100, 50],
            'yellow' => ['#ffff00', 60, 100, 50],
            'green' => ['#00ff00', 120, 100, 50],
            'cyan' => ['#00ffff', 180, 100, 50],
            'blue' => ['#0000ff', 240, 100, 50],
            'magenta' => ['#ff00ff', 300, 100, 50],
            'white' => ['#ffffff', 0, 0, 100],
            'black' => ['#000000', 0, 0, 0],
            'dark red' => ['#800000', 0, 100, 25.098039215686274],
            'pink' => ['#ff7aa8', 339.2481203007519, 100, 73.92156862745098],
        ];
    }

    #[DataProvider('knownColors')]
    public function test_hex_to_hsl(string $hex, float $hue, float $saturation, float $lightness): void
    {
        $hsl = ColorConverter::hexToHsl($hex);

        $this->assertEqualsWithDelta($hue, $hsl->hue, 0.0001);
        $this->assertEqualsWithDelta($saturation, $hsl->saturation, 0.0001);
        $this->assertEqualsWithDelta($lightness, $hsl->lightness, 0.0001);
    }

    #[DataProvider('knownColors')]
    public function test_hsl_to_hex(string $hex, float $hue, float $saturation, float $lightness): void
    {
        $this->assertSame($hex, ColorConverter::hslToHex(new Hsl($hue, $saturation, $lightness)));
    }

    public function test_grays_have_no_hue_and_no_saturation(): void
    {
        $gray = ColorConverter::hexToHsl('#808080');

        $this->assertSame(0.0, $gray->hue);
        $this->assertSame(0.0, $gray->saturation);
        $this->assertEqualsWithDelta(50.196, $gray->lightness, 0.001);
    }

    public function test_hex_survives_a_round_trip_through_hsl(): void
    {
        $checked = 0;
        foreach (range(0, 255, 15) as $red) {
            foreach (range(0, 255, 15) as $green) {
                foreach (range(0, 255, 15) as $blue) {
                    $hex = sprintf('#%02x%02x%02x', $red, $green, $blue);
                    $this->assertSame($hex, ColorConverter::hslToHex(ColorConverter::hexToHsl($hex)), $hex);
                    $checked++;
                }
            }
        }
        $this->assertSame(18 ** 3, $checked);
    }

    public function test_every_gray_and_the_extremes_round_trip(): void
    {
        foreach (range(0, 255) as $value) {
            $hex = sprintf('#%02x%02x%02x', $value, $value, $value);
            $this->assertSame($hex, ColorConverter::hslToHex(ColorConverter::hexToHsl($hex)));
        }
        foreach (['#010000', '#000001', '#fffffe', '#fe0000', '#00fe00'] as $hex) {
            $this->assertSame($hex, ColorConverter::hslToHex(ColorConverter::hexToHsl($hex)));
        }
    }

    public function test_upper_case_hex_is_accepted_and_written_in_lower_case(): void
    {
        $this->assertSame('#ff7aa8', ColorConverter::hslToHex(ColorConverter::hexToHsl('#FF7AA8')));
    }

    #[DataProvider('invalidColors')]
    public function test_invalid_hex_is_rejected(string $value): void
    {
        $this->assertFalse(ColorConverter::isValidHex($value));
        $this->expectException(InvalidArgumentException::class);
        ColorConverter::hexToHsl($value);
    }

    /** @return array<string, array{string}> */
    public static function invalidColors(): array
    {
        return [
            'name' => ['blue'],
            'no hash' => ['ff0000'],
            'short' => ['#f00'],
            'too long' => ['#ff000000'],
            'bad digit' => ['#gg0000'],
            'empty' => [''],
        ];
    }

    public function test_hue_is_wrapped_into_zero_to_360(): void
    {
        $this->assertSame(324.0, Hsl::wrapHue(-36));
        $this->assertSame(36.0, Hsl::wrapHue(396));
        $this->assertSame(0.0, Hsl::wrapHue(360));
        $this->assertSame(0.0, Hsl::wrapHue(-720));
        $this->assertSame(0.0, Hsl::wrapHue(0));
        $this->assertLessThan(360.0, Hsl::wrapHue(-1.0E-18));
        $this->assertGreaterThanOrEqual(0.0, Hsl::wrapHue(-1.0E-18));
    }

    public function test_saturation_and_lightness_are_clamped(): void
    {
        $hsl = new Hsl(10, 130, -5);
        $this->assertSame(100.0, $hsl->saturation);
        $this->assertSame(0.0, $hsl->lightness);

        $hsl = new Hsl(10, -3, 104);
        $this->assertSame(0.0, $hsl->saturation);
        $this->assertSame(100.0, $hsl->lightness);
    }
}
