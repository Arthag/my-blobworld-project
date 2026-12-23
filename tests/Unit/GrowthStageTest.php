<?php

namespace Tests\Unit;

use App\Enums\ColorModel;
use App\Enums\GrowthStage;
use App\Enums\MeshMaterialModel;
use App\Enums\MeshModel;
use App\Models\Blob;
use App\ValueObjects\BlobGenes;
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

    /** @return array<string, array{string, float}> */
    public static function multipliers(): array
    {
        return [
            'baby' => ['PT0S', 0.5],
            'last minute of babyhood' => ['PT23H59M', 0.5],
            'juvenile' => ['P1D', 0.75],
            'last minute of juvenility' => ['P2DT23H59M', 0.75],
            'adult' => ['P3D', 1.0],
        ];
    }

    #[DataProvider('multipliers')]
    public function test_visual_size_is_adult_size_times_the_stage_multiplier(string $age, float $multiplier): void
    {
        $now = CarbonImmutable::parse('2026-06-01 12:00:00', 'UTC');
        $blob = $this->blobAged($age, $now, 1.6);

        $this->assertEqualsWithDelta($multiplier, $blob->growthStage($now)->sizeMultiplier(), 0.00001);
        $this->assertEqualsWithDelta(1.6 * $multiplier, $blob->visualSize($now), 0.00001);
        // The inherited adult size is never touched.
        $this->assertSame(1.6, $blob->genes->size);
    }

    public function test_age_is_counted_in_whole_seconds_from_the_birthday(): void
    {
        $now = CarbonImmutable::parse('2026-06-01 12:00:00', 'UTC');

        $this->assertSame(0, $this->blobAged('PT0S', $now)->ageInSeconds($now));
        $this->assertSame(59, $this->blobAged('PT59S', $now)->ageInSeconds($now));
        $this->assertSame(86400, $this->blobAged('P1D', $now)->ageInSeconds($now));
        $this->assertSame(3 * 86400 + 3661, $this->blobAged('P3DT1H1M1S', $now)->ageInSeconds($now));
        // A birthday in the future is age 0, never negative.
        $this->assertSame(0, (new Blob(['birthday' => $now->addHour()]))->ageInSeconds($now));
    }

    public function test_adulthood_and_the_next_stage_come_from_the_birthday(): void
    {
        $now = CarbonImmutable::parse('2026-06-01 12:00:00', 'UTC');
        $born = CarbonImmutable::parse('2026-06-01 06:00:00', 'UTC');
        $blob = new Blob(['birthday' => $born]);

        $this->assertTrue($blob->adultAt()->equalTo($born->addDays(3)));
        $this->assertTrue($blob->nextStageAt($now)->equalTo($born->addDay()));
        $this->assertSame(3 * 86400 - 6 * 3600, $blob->secondsUntilAdult($now));

        $later = $born->addDays(2);
        $this->assertTrue($blob->nextStageAt($later)->equalTo($born->addDays(3)));

        $adultNow = $born->addDays(3);
        $this->assertNull($blob->nextStageAt($adultNow));
        $this->assertSame(0, $blob->secondsUntilAdult($adultNow));
        $this->assertSame(0, $blob->secondsUntilAdult($born->addDays(30)));
    }

    public function test_the_multipliers_are_read_from_the_configuration(): void
    {
        config(['blobworld.growth.multipliers.baby' => 0.4]);

        $this->assertEqualsWithDelta(0.4, GrowthStage::Baby->sizeMultiplier(), 0.00001);
    }

    private function blobAged(string $age, CarbonImmutable $now, float $size = 1.0): Blob
    {
        $blob = new Blob(['birthday' => $now->sub(new \DateInterval($age))]);
        $blob->genes = new BlobGenes(
            ColorModel::Unicolor, ['#336699'], ['#112233'],
            MeshModel::Round, MeshMaterialModel::Smooth, $size,
        );

        return $blob;
    }
}
