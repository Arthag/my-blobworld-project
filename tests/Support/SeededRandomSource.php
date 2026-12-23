<?php

namespace Tests\Support;

use App\Services\Genetics\RandomSource;

/** A tiny linear congruential generator: many different, but always identical, numbers per seed. */
class SeededRandomSource implements RandomSource
{
    public function __construct(private int $state) {}

    public function float(): float
    {
        $this->state = ($this->state * 1103515245 + 12345) & 0x7FFFFFFF;

        return $this->state / 0x80000000;
    }
}
