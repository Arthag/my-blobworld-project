<?php

namespace App\Services\Genetics;

/**
 * The only source of randomness for genetics. Inject a scripted implementation in tests so results
 * are predictable (see tests/Support/SequenceRandomSource.php).
 */
interface RandomSource
{
    /** A number in the half-open range [0, 1). */
    public function float(): float;
}
