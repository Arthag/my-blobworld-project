<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A Blob cannot be moved. `reason` is a key of lang/{locale}/habitats.php under "errors".
 */
class BlobMoveException extends RuntimeException
{
    public const NOT_OWNER = 'not_owner';

    public const RELEASED = 'released';

    public const BREEDING = 'breeding';

    public const OFFERED = 'offered';

    public const NURSERY_NOT_ADULT = 'nursery_not_adult';

    public const INVALID_TARGET = 'invalid_target';

    public const HABITAT_FULL = 'habitat_full';

    public function __construct(public readonly string $reason)
    {
        parent::__construct("Blob cannot be moved: {$reason}");
    }
}
