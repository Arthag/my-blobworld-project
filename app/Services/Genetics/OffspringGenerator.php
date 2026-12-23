<?php

namespace App\Services\Genetics;

use App\Enums\BlobGender;
use App\ValueObjects\BlobGenes;
use Carbon\CarbonInterface;

/**
 * Generates a newborn from two parents. Pure: it writes nothing to the database and does not read
 * the clock; the breeding process (Milestone 8) passes in the birthday and the parents' IDs.
 *
 * Interface:
 *   generate(BlobGenes $mother, BlobGenes $father, int $motherId, int $fatherId, CarbonInterface $birthday): OffspringData
 *
 * Draw order: all gene draws first (see GeneInheritance), then one draw for the gender:
 * below 0.5 male, otherwise female.
 */
class OffspringGenerator
{
    public function __construct(
        private readonly GeneInheritance $inheritance,
        private readonly RandomSource $random,
    ) {}

    public function generate(
        BlobGenes $mother,
        BlobGenes $father,
        int $motherId,
        int $fatherId,
        CarbonInterface $birthday,
    ): OffspringData {
        $genes = $this->inheritance->inherit($mother, $father);
        $gender = Dice::pick($this->random, [BlobGender::Male, BlobGender::Female]);

        return new OffspringData($gender, $genes, $motherId, $fatherId, $birthday);
    }
}
