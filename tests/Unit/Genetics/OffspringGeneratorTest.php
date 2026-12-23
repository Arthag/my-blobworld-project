<?php

namespace Tests\Unit\Genetics;

use App\Enums\BlobGender;
use App\Enums\ColorModel;
use App\Enums\MeshMaterialModel;
use App\Enums\MeshModel;
use App\Services\Genetics\ColorMutator;
use App\Services\Genetics\GeneInheritance;
use App\Services\Genetics\GeneticsSettings;
use App\Services\Genetics\OffspringData;
use App\Services\Genetics\OffspringGenerator;
use App\Services\Genetics\RandomSource;
use App\Services\Genetics\SystemRandomSource;
use App\ValueObjects\BlobGenes;
use Carbon\CarbonImmutable;
use Tests\Support\SequenceRandomSource;
use Tests\TestCase;

/**
 * Draw order of OffspringGenerator: the seven-or-more gene draws of GeneInheritance, then the gender
 * (below 0.5 male, otherwise female). The helper below scripts a child that has no mutations.
 */
class OffspringGeneratorTest extends TestCase
{
    private function genes(string $color = '#ff0000', float $size = 1.0, MeshMaterialModel $material = MeshMaterialModel::Smooth): BlobGenes
    {
        return new BlobGenes(ColorModel::Unicolor, [$color], ['#00ffff'], MeshModel::Round, $material, $size);
    }

    /** Gene draws for unicolor parents without mutation: color source, 2 mutation chances, mesh, material, size. */
    private function geneDraws(float $size = 0.5): array
    {
        return [0.1, 0.9, 0.9, 0.0, 0.0, $size];
    }

    private function generator(array $draws): array
    {
        $settings = new GeneticsSettings;
        $random = new SequenceRandomSource($draws);
        $generator = new OffspringGenerator(new GeneInheritance($settings, new ColorMutator($settings, $random), $random), $random);

        return [$generator, $random];
    }

    private function generate(array $draws, ?BlobGenes $mother = null, ?BlobGenes $father = null, int $motherId = 11, int $fatherId = 22): OffspringData
    {
        [$generator, $random] = $this->generator($draws);
        $birthday = CarbonImmutable::parse('2026-06-01 12:10:00', 'UTC');

        $offspring = $generator->generate($mother ?? $this->genes(), $father ?? $this->genes('#0000ff'), $motherId, $fatherId, $birthday);
        $this->assertSame(0, $random->remaining(), 'Unexpected number of random draws.');

        return $offspring;
    }

    public function test_the_gender_is_male_below_one_half_and_female_otherwise(): void
    {
        $this->assertSame(BlobGender::Male, $this->generate([...$this->geneDraws(), 0.0])->gender);
        $this->assertSame(BlobGender::Male, $this->generate([...$this->geneDraws(), 0.4999999])->gender);
        $this->assertSame(BlobGender::Female, $this->generate([...$this->geneDraws(), 0.5])->gender);
        $this->assertSame(BlobGender::Female, $this->generate([...$this->geneDraws(), 0.9999999])->gender);
    }

    public function test_the_gender_does_not_depend_on_the_parents_genes(): void
    {
        $a = $this->generate([...$this->geneDraws(), 0.7], $this->genes('#111111'), $this->genes('#222222'));
        $b = $this->generate([...$this->geneDraws(), 0.7], $this->genes('#333333', 1.9), $this->genes('#444444', 0.6));

        $this->assertSame($a->gender, $b->gender);
    }

    public function test_it_keeps_the_parent_ids_and_the_birthday(): void
    {
        $offspring = $this->generate([...$this->geneDraws(), 0.7], motherId: 45, fatherId: 78);

        $this->assertSame(45, $offspring->motherId);
        $this->assertSame(78, $offspring->fatherId);
        $this->assertSame('2026-06-01T12:10:00Z', $offspring->birthday->toIso8601ZuluString());
    }

    public function test_it_builds_the_genes_from_both_parents(): void
    {
        $mother = $this->genes('#ff0000', 1.2, MeshMaterialModel::Smooth);
        $father = $this->genes('#0000ff', 1.6, MeshMaterialModel::Shiny);

        // Colors from the mother, material from the father, size +5%.
        $offspring = $this->generate([0.1, 0.9, 0.9, 0.0, 0.9, 0.75, 0.2], $mother, $father);

        $this->assertSame(['#ff0000'], $offspring->genes->colors);
        $this->assertSame(['#00ffff'], $offspring->genes->gloomColors);
        $this->assertSame(MeshMaterialModel::Shiny, $offspring->genes->meshMaterialModel);
        $this->assertEqualsWithDelta(1.47, $offspring->genes->size, 0.0000001);
        $this->assertSame(BlobGender::Male, $offspring->gender);
    }

    public function test_the_attributes_are_ready_for_creating_a_blob(): void
    {
        $offspring = $this->generate([...$this->geneDraws(), 0.9]);
        $attributes = $offspring->toAttributes();

        $this->assertSame(['name', 'gender', 'birthday', 'genes', 'mother_id', 'father_id'], array_keys($attributes));
        $this->assertNull($attributes['name'], 'The name stays empty so the default name can be shown in any language.');
        $this->assertSame(BlobGender::Female, $attributes['gender']);
        $this->assertSame(11, $attributes['mother_id']);
        $this->assertSame(22, $attributes['father_id']);
        $this->assertSame($offspring->genes, $attributes['genes']);
    }

    public function test_the_same_script_always_gives_the_same_offspring(): void
    {
        $script = [0.9, 0.05, 0.3, 0.8, 0.2, 0.9, 0.9, 0.2, 0.1, 0.61];
        $mother = $this->genes('#4488ff', 1.1);
        $father = $this->genes('#ff8844', 1.7, MeshMaterialModel::Shiny);

        $first = $this->generate($script, $mother, $father)->toAttributes();
        $second = $this->generate($script, $mother, $father)->toAttributes();

        $this->assertEquals($first, $second);
    }

    public function test_it_draws_nothing_it_was_not_asked_to(): void
    {
        [$generator] = $this->generator($this->geneDraws());

        $this->expectException(\OutOfBoundsException::class);
        $generator->generate($this->genes(), $this->genes(), 1, 2, CarbonImmutable::now('UTC'));
    }

    public function test_the_container_builds_a_working_generator_with_real_randomness(): void
    {
        $this->assertInstanceOf(SystemRandomSource::class, app(RandomSource::class));
        $generator = app(OffspringGenerator::class);
        $mother = $this->genes('#ff0000', 0.5);
        $father = $this->genes('#0000ff', 2.0);

        // Whatever the dice say, the result must always be valid and inside the allowed ranges.
        for ($i = 0; $i < 100; $i++) {
            $child = $generator->generate($mother, $father, 1, 2, CarbonImmutable::now('UTC'));

            $this->assertGreaterThanOrEqual(0.5, $child->genes->size);
            $this->assertLessThanOrEqual(2.0, $child->genes->size);
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $child->genes->colors[0]);
            $this->assertContains($child->gender, BlobGender::cases());
        }
    }

    public function test_the_random_source_stays_inside_zero_to_one(): void
    {
        $source = new SystemRandomSource;

        for ($i = 0; $i < 1000; $i++) {
            $value = $source->float();
            $this->assertGreaterThanOrEqual(0.0, $value);
            $this->assertLessThan(1.0, $value);
        }
    }

    public function test_settings_are_read_from_one_configuration_place(): void
    {
        config(['blobworld.genetics.mutation_chance' => 0.25, 'blobworld.genetics.hue_range' => 12]);

        $settings = app(GeneticsSettings::class);

        $this->assertSame(0.25, $settings->mutationChance);
        $this->assertSame(12.0, $settings->hueRange);
        $this->assertSame(10.0, $settings->saturationRange);
        $this->assertSame(10.0, $settings->lightnessRange);
        $this->assertSame(0.10, $settings->sizeVariation);
        $this->assertSame(0.5, $settings->minSize);
        $this->assertSame(2.0, $settings->maxSize);
    }

    public function test_the_default_settings_match_the_game_design(): void
    {
        $settings = GeneticsSettings::fromConfig();

        $this->assertSame(0.10, $settings->mutationChance);
        $this->assertSame(36.0, $settings->hueRange);
        $this->assertSame(10.0, $settings->saturationRange);
        $this->assertSame(10.0, $settings->lightnessRange);
        $this->assertSame(0.10, $settings->sizeVariation);
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new GeneticsSettings(mutationChance: 1.5);
    }
}
