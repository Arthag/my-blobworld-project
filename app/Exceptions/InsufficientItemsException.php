<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientItemsException extends RuntimeException
{
    public function __construct(public readonly string $itemKey, public readonly int $required)
    {
        parent::__construct("Not enough of item {$itemKey}: {$required} required.");
    }
}
