<?php

namespace App\Exceptions;

use RuntimeException;

/** A Blob cannot be released. `reason` is a key of lang/{locale}/release.php under "errors". */
class BlobReleaseException extends RuntimeException
{
    public const NOT_OWNER = 'not_owner';

    public const ALREADY_RELEASED = 'already_released';

    public const BREEDING = 'breeding';

    public const OFFERED = 'offered';

    public const NOT_ADULT = 'not_adult';

    public function __construct(public readonly string $reason)
    {
        parent::__construct("Blob cannot be released: {$reason}");
    }
}
