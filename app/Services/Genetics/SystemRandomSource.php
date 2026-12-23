<?php

namespace App\Services\Genetics;

/** Production randomness, backed by PHP's secure random generator. */
class SystemRandomSource implements RandomSource
{
    private const RESOLUTION = 9007199254740992; // 2^53, the largest range a float represents exactly.

    public function float(): float
    {
        return random_int(0, self::RESOLUTION - 1) / self::RESOLUTION;
    }
}
