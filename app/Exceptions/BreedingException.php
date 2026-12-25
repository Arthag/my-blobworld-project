<?php

namespace App\Exceptions;

use RuntimeException;

/** Breeding cannot start or be collected. `reason` is a key of lang/{locale}/breeding.php under "errors". */
class BreedingException extends RuntimeException
{
    public const SAME_BLOB = 'same_blob';

    public const NOT_OWNER = 'not_owner';

    public const WRONG_GENDER = 'wrong_gender';

    public const RELEASED = 'released';

    public const NOT_ADULT = 'not_adult';

    public const NOT_IN_BOX = 'not_in_box';

    public const ALREADY_BREEDING = 'already_breeding';

    public const BOX_BUSY = 'box_busy';

    public const NOT_READY = 'not_ready';

    public const ALREADY_COLLECTED = 'already_collected';

    public const NURSERY_FULL = 'nursery_full';

    public const OFFER_UNAVAILABLE = 'offer_unavailable';

    public const OWN_OFFER = 'own_offer';

    public const NOT_ENOUGH_COINS = 'not_enough_coins';

    public function __construct(public readonly string $reason)
    {
        parent::__construct("Breeding failed: {$reason}");
    }
}
