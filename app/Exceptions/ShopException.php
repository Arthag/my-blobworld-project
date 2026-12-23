<?php

namespace App\Exceptions;

use RuntimeException;

/** A purchase was refused. `reason` is a key of lang/{locale}/shop.php under "errors". */
class ShopException extends RuntimeException
{
    public const LIMIT_REACHED = 'limit_reached';

    public const NOT_ENOUGH_COINS = 'not_enough_coins';

    /** The player's shop state changed since the page was loaded (for example a repeated request). */
    public const STALE = 'stale';

    public function __construct(public readonly string $reason)
    {
        parent::__construct("Purchase refused: {$reason}");
    }
}
