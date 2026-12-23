<?php

namespace App\Services\Breeding;

use App\Models\Blob;
use App\Services\Achievements\Achievement;

/** What a successful collection produced. */
final readonly class CollectionResult
{
    /** @param  list<Achievement>  $achievements  Achievements unlocked by this collection. */
    public function __construct(public Blob $offspring, public array $achievements) {}
}
