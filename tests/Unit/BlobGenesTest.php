<?php

namespace Tests\Unit;

use App\ValueObjects\BlobGenes;
use InvalidArgumentException;
use Tests\TestCase;

class BlobGenesTest extends TestCase
{
    private function data(array $overrides = []): array
    {
        return [
            'colorModel' => 'unicolor',
            'colors' => ['#4488ff'],
            'gloomColors' => ['#00ffff'],
            'meshModel' => 'round',
            'meshMaterialModel' => 'smooth',
            'size' => 1.4,
            ...$overrides,
        ];
    }

    public function test_it_round_trips_through_an_array(): void
    {
        $genes = BlobGenes::fromArray($this->data());

        $this->assertSame($this->data(), $genes->toArray());
    }

    public function test_size_must_be_within_the_game_range(): void
    {
        BlobGenes::fromArray($this->data(['size' => 0.5]));
        BlobGenes::fromArray($this->data(['size' => 2.0]));

        $this->expectException(InvalidArgumentException::class);
        BlobGenes::fromArray($this->data(['size' => 2.01]));
    }

    public function test_size_below_the_minimum_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BlobGenes::fromArray($this->data(['size' => 0.49]));
    }

    public function test_colors_must_be_hex_and_not_empty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BlobGenes::fromArray($this->data(['colors' => ['blue']]));
    }

    public function test_empty_gloom_colors_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BlobGenes::fromArray($this->data(['gloomColors' => []]));
    }

    public function test_unknown_material_is_rejected(): void
    {
        $this->expectException(\ValueError::class);
        BlobGenes::fromArray($this->data(['meshMaterialModel' => 'furry']));
    }

    public function test_missing_genes_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $data = $this->data();
        unset($data['size']);
        BlobGenes::fromArray($data);
    }
}
