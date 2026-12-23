<?php

namespace App\ValueObjects;

use App\Enums\ColorModel;
use App\Enums\MeshMaterialModel;
use App\Enums\MeshModel;
use InvalidArgumentException;

/**
 * Appearance genes of a Blob, stored in the JSONB column `blobs.genes`.
 * Immutable. Construction validates the shape so invalid genes never reach the database.
 */
final readonly class BlobGenes
{
    /**
     * @param  list<string>  $colors  Normal colors as #rrggbb.
     * @param  list<string>  $gloomColors  Colors shown when the lights are off, as #rrggbb.
     */
    public function __construct(
        public ColorModel $colorModel,
        public array $colors,
        public array $gloomColors,
        public MeshModel $meshModel,
        public MeshMaterialModel $meshMaterialModel,
        public float $size,
    ) {
        self::assertColors('colors', $colors);
        self::assertColors('gloomColors', $gloomColors);

        $min = (float) config('blobworld.size.min');
        $max = (float) config('blobworld.size.max');
        if ($size < $min || $size > $max) {
            throw new InvalidArgumentException("Blob size must be between {$min} and {$max}, got {$size}.");
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        foreach (['colorModel', 'colors', 'gloomColors', 'meshModel', 'meshMaterialModel', 'size'] as $key) {
            if (! array_key_exists($key, $data)) {
                throw new InvalidArgumentException("Missing gene: {$key}.");
            }
        }

        return new self(
            ColorModel::from($data['colorModel']),
            array_values($data['colors']),
            array_values($data['gloomColors']),
            MeshModel::from($data['meshModel']),
            MeshMaterialModel::from($data['meshMaterialModel']),
            (float) $data['size'],
        );
    }

    /**
     * @return array{colorModel: string, colors: list<string>, gloomColors: list<string>, meshModel: string, meshMaterialModel: string, size: float}
     */
    public function toArray(): array
    {
        return [
            'colorModel' => $this->colorModel->value,
            'colors' => $this->colors,
            'gloomColors' => $this->gloomColors,
            'meshModel' => $this->meshModel->value,
            'meshMaterialModel' => $this->meshMaterialModel->value,
            'size' => $this->size,
        ];
    }

    /**
     * @param  array<mixed>  $colors
     */
    private static function assertColors(string $name, array $colors): void
    {
        // The maximum number of colors per model is an open question, so only "at least one" is enforced.
        if ($colors === []) {
            throw new InvalidArgumentException("{$name} must contain at least one color.");
        }

        foreach ($colors as $color) {
            if (! is_string($color) || ! preg_match('/^#[0-9a-f]{6}$/i', $color)) {
                throw new InvalidArgumentException("{$name} must contain #rrggbb colors.");
            }
        }
    }
}
