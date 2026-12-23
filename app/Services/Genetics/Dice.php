<?php

namespace App\Services\Genetics;

use InvalidArgumentException;

/**
 * The few random decisions genetics needs, all built on one draw of RandomSource::float() each.
 * Every method consumes exactly one draw, which keeps the order of draws easy to document and test.
 */
final class Dice
{
    /** True with the given probability. `chance(0.1)` succeeds for draws below 0.1. */
    public static function chance(RandomSource $random, float $probability): bool
    {
        return $random->float() < $probability;
    }

    /** A number between $min (inclusive) and $max (exclusive), uniformly distributed. */
    public static function between(RandomSource $random, float $min, float $max): float
    {
        return $min + ($max - $min) * $random->float();
    }

    /**
     * One element of the list, each equally likely. Draws below 1/n pick the first element.
     *
     * @template T
     *
     * @param  list<T>  $items
     * @return T
     */
    public static function pick(RandomSource $random, array $items): mixed
    {
        if ($items === []) {
            throw new InvalidArgumentException('Cannot pick from an empty list.');
        }

        return $items[(int) floor($random->float() * count($items))];
    }
}
