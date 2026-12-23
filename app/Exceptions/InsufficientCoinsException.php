<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientCoinsException extends RuntimeException
{
    public function __construct(public readonly int $balance, public readonly int $required)
    {
        parent::__construct("Not enough coins: {$balance} available, {$required} required.");
    }
}
