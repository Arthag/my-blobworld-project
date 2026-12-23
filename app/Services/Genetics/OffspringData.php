<?php

namespace App\Services\Genetics;

use App\Enums\BlobGender;
use App\ValueObjects\BlobGenes;
use Carbon\CarbonInterface;

/**
 * Everything about a newborn Blob that genetics decides. Nothing has been saved yet.
 * The owner and the habitat are not part of it: the breeding process supplies them (Milestone 8).
 */
final readonly class OffspringData
{
    public function __construct(
        public BlobGender $gender,
        public BlobGenes $genes,
        public int $motherId,
        public int $fatherId,
        /** The breeding completion time. */
        public CarbonInterface $birthday,
    ) {}

    /**
     * Attributes for `Blob::create([...$offspring->toAttributes(), 'user_id' => ..., ...])`.
     * `name` is NULL on purpose: a Blob without its own name shows the default name for its gender
     * in the viewer's language (Blob::displayName()).
     *
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'name' => null,
            'gender' => $this->gender,
            'birthday' => $this->birthday,
            'genes' => $this->genes,
            'mother_id' => $this->motherId,
            'father_id' => $this->fatherId,
        ];
    }
}
