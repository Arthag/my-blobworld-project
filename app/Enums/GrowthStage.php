<?php

namespace App\Enums;

/**
 * Derived from a Blob's birthday, never stored.
 * Age boundaries are the proposed initial rules from docs/game-design.md section 7
 * and are configured in config/blobworld.php.
 */
enum GrowthStage: string
{
    case Baby = 'baby';
    case Juvenile = 'juvenile';
    case Adult = 'adult';
}
