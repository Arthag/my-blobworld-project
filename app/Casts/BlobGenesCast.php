<?php

namespace App\Casts;

use App\ValueObjects\BlobGenes;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Casts the JSONB `genes` column to a BlobGenes value object and back.
 *
 * @implements CastsAttributes<BlobGenes, BlobGenes>
 */
class BlobGenesCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?BlobGenes
    {
        if ($value === null) {
            return null;
        }

        return BlobGenes::fromArray(json_decode($value, true, flags: JSON_THROW_ON_ERROR));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        if (! $value instanceof BlobGenes) {
            throw new InvalidArgumentException('The genes attribute must be a BlobGenes instance.');
        }

        return json_encode($value->toArray(), JSON_THROW_ON_ERROR);
    }
}
