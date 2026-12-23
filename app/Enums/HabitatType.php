<?php

namespace App\Enums;

/**
 * Places that can hold Blobs. The Breeding Box is intentionally not a habitat:
 * its two parents are held by a breeding session (see docs/decisions.md 3.1.1).
 */
enum HabitatType: string
{
    case BlobBox = 'blob_box';
    case Nursery = 'nursery';
    case OpenField = 'open_field';
}
