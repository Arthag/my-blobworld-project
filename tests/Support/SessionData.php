<?php

namespace Tests\Support;

use App\Enums\BlobGender;
use App\Enums\ColorModel;
use App\Enums\MeshMaterialModel;
use App\Enums\MeshModel;
use App\ValueObjects\BlobGenes;

/** Offspring columns that every breeding session needs, for tests that create sessions directly. */
class SessionData
{
    /** @return array{offspring_gender: BlobGender, offspring_genes: BlobGenes} */
    public static function offspring(float $size = 1.0): array
    {
        return [
            'offspring_gender' => BlobGender::Female,
            'offspring_genes' => new BlobGenes(
                ColorModel::Unicolor, ['#336699'], ['#112233'], MeshModel::Round, MeshMaterialModel::Smooth, $size,
            ),
        ];
    }
}
