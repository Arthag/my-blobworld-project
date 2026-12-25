<?php

namespace App\Exceptions;

use RuntimeException;

/** An offer cannot be published or withdrawn. `reason` is a key of lang/{locale}/community.php under "errors". */
class OfferException extends RuntimeException
{
    public const NOT_OWNER = 'not_owner';

    public const LIMIT_REACHED = 'limit_reached';

    public const ALREADY_OFFERED = 'already_offered';

    public const INVALID_FEE = 'invalid_fee';

    public const ALREADY_WITHDRAWN = 'already_withdrawn';

    public function __construct(public readonly string $reason)
    {
        parent::__construct("Offer failed: {$reason}");
    }
}
