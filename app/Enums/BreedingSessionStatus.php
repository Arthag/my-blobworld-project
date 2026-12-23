<?php

namespace App\Enums;

/**
 * Persisted states only. "Ready to collect" is derived from `ends_at`,
 * see BreedingSession::isReady().
 */
enum BreedingSessionStatus: string
{
    case Active = 'active';
    case Collected = 'collected';
    case Cancelled = 'cancelled';
}
