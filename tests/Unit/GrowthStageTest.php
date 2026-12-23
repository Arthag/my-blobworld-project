<?php

namespace Tests\Unit;

use App\Enums\GrowthStage;
use App\Models\Blob;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GrowthStageTest extends TestCase
{
    /** @return array<string, array{string, GrowthStage}> */
    public static function ages(): array
    {
        return [
            'just born' => ['PT0S', GrowthStage::Baby],
            'just under 1 day' => ['PT23H59M', GrowthStage::Baby],
            'exactly 1 day' => ['P1D', GrowthStage::Juvenile],
            'just under 3 days' => ['P2DT23H59M', GrowthStage::Juvenile],
            'exactly 3 days' => ['P3D', GrowthStage::Adult],
            'old' => ['P400D', GrowthStage::Adult],
        ];
    }

    #[DataProvider('ages')]
    public function test_stage_is_derived_from_the_birthday(string $age, GrowthStage $expected): void
    {
        $now = CarbonImmutable::parse('2026-06-01 12:00:00', 'UTC');
        $blob = new Blob(['birthday' => $now->sub(new \DateInterval($age))]);

        $this->assertSame($expected, $blob->growthStage($now));
    }

    public function test_a_future_birthday_counts_as_baby(): void
    {
        $now = CarbonImmutable::parse('2026-06-01 12:00:00', 'UTC');
        $blob = new Blob(['birthday' => $now->addMinutes(10)]);

        $this->assertSame(GrowthStage::Baby, $blob->growthStage($now));
    }

    public function test_it_uses_the_server_clock_by_default(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-06-01 12:00:00', 'UTC'));
        $blob = new Blob(['birthday' => CarbonImmutable::parse('2026-05-30 12:00:00', 'UTC')]);
        $this->assertSame(GrowthStage::Juvenile, $blob->growthStage());

        $this->travel(1)->days();
        $this->assertSame(GrowthStage::Adult, $blob->growthStage());
    }
}
