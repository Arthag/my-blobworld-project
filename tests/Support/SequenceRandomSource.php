<?php

namespace Tests\Support;

use App\Services\Genetics\RandomSource;
use OutOfBoundsException;

/**
 * Returns the scripted numbers one by one, so a test decides every random choice.
 * Running out of numbers is an error: it means the code draws more often than the test expects.
 */
class SequenceRandomSource implements RandomSource
{
    /** @param  list<float|int>  $values  Numbers in [0, 1), in the order they will be drawn. */
    public function __construct(private array $values) {}

    public function float(): float
    {
        if ($this->values === []) {
            throw new OutOfBoundsException('The scripted random sequence is exhausted.');
        }

        return (float) array_shift($this->values);
    }

    public function remaining(): int
    {
        return count($this->values);
    }
}
