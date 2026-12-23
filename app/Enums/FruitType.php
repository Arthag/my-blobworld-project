<?php

namespace App\Enums;

/**
 * The initial fruit catalog (docs/decisions.md 3.8). Fruits have no effect in Version 1.
 * Each case has a matching row in `items` (created by the inventory migration).
 */
enum FruitType: string
{
    case BlueMoon = 'blue_moon';
    case Rainbow = 'rainbow';
    case Black = 'black';
    case Bright = 'bright';

    /** Stable key of the matching `items` row. */
    public function itemKey(): string
    {
        return 'fruit_'.$this->value;
    }

    /** Placeholder color for the inventory until real images exist. */
    public function color(): string
    {
        return match ($this) {
            self::BlueMoon => '#3b5bdb',
            self::Rainbow => '#e64980',
            self::Black => '#212529',
            self::Bright => '#ffe066',
        };
    }
}
