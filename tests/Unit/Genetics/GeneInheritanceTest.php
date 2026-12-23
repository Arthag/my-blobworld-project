<?php

namespace Tests\Unit\Genetics;

use App\Enums\ColorModel;
use App\Enums\MeshMaterialModel;
use App\Enums\MeshModel;
use App\Services\Genetics\ColorMutator;
use App\Services\Genetics\GeneInheritance;
use App\Services\Genetics\GeneticsSettings;
use App\ValueObjects\BlobGenes;
use Tests\Support\SequenceRandomSource;
use Tests\TestCase;

/**
 * Draw order of GeneInheritance (see its docblock):
 *   color source, normal color mutations, gloom color mutations, mesh source, material source, size variation.
 * Draws below 0.5 pick the mother, 0.5 and above the father. A mutation chance draw of 0.9 means "no mutation".
 */
class GeneInheritanceTest extends TestCase
{
    private const MOTHER = 0.1;

    private const FATHER = 0.9;

    private const NO_MUTATION = 0.9;

    private const NO_CHANGE = 0.5;

    private function genes(
        ColorModel $model = ColorModel::Unicolor,
        array $colors = ['#ff0000'],
        array $gloom = ['#00ffff'],
        MeshMaterialModel $material = MeshMaterialModel::Smooth,
        float $size = 1.0,
    ): BlobGenes {
        return new BlobGenes($model, $colors, $gloom, MeshModel::Round, $material, $size);
    }

    /** @return array{GeneInheritance, SequenceRandomSource} */
    private function inheritance(array $draws, ?GeneticsSettings $settings = null): array
    {
        $settings ??= new GeneticsSettings;
        $random = new SequenceRandomSource($draws);

        return [new GeneInheritance($settings, new ColorMutator($settings, $random), $random), $random];
    }

    public function test_the_color_model_comes_from_the_mother_when_she_is_picked(): void
    {
        [$inheritance, $random] = $this->inheritance([self::MOTHER, self::NO_MUTATION, self::NO_MUTATION, 0, 0, self::NO_CHANGE]);

        $child = $inheritance->inherit(
            $this->genes(ColorModel::Unicolor),
            $this->genes(ColorModel::Gradient, ['#111111', '#222222'], ['#333333', '#444444']),
        );

        $this->assertSame(ColorModel::Unicolor, $child->colorModel);
        $this->assertSame(0, $random->remaining());
    }

    public function test_the_color_model_comes_from_the_father_when_he_is_picked(): void
    {
        [$inheritance] = $this->inheritance([self::FATHER, self::NO_MUTATION, self::NO_MUTATION, self::NO_MUTATION, self::NO_MUTATION, 0, 0, self::NO_CHANGE]);

        $child = $inheritance->inherit(
            $this->genes(ColorModel::Unicolor),
            $this->genes(ColorModel::Gradient, ['#111111', '#222222'], ['#333333', '#444444']),
        );

        $this->assertSame(ColorModel::Gradient, $child->colorModel);
    }

    public function test_the_boundary_between_mother_and_father_is_one_half(): void
    {
        $mother = $this->genes(colors: ['#aa0000']);
        $father = $this->genes(colors: ['#00aa00']);

        [$below] = $this->inheritance([0.4999999, self::NO_MUTATION, self::NO_MUTATION, 0, 0, self::NO_CHANGE]);
        [$above] = $this->inheritance([0.5, self::NO_MUTATION, self::NO_MUTATION, 0, 0, self::NO_CHANGE]);

        $this->assertSame(['#aa0000'], $below->inherit($mother, $father)->colors);
        $this->assertSame(['#00aa00'], $above->inherit($mother, $father)->colors);
    }

    public function test_colors_and_gloom_colors_come_from_the_parent_that_supplied_the_color_model(): void
    {
        $mother = $this->genes(ColorModel::Unicolor, ['#aa0000'], ['#bb0000']);
        $father = $this->genes(ColorModel::Gradient, ['#00aa00', '#0000aa'], ['#00bb00', '#0000bb']);

        [$fromFather] = $this->inheritance([self::FATHER, ...array_fill(0, 4, self::NO_MUTATION), 0, 0, self::NO_CHANGE]);
        $child = $fromFather->inherit($mother, $father);

        $this->assertSame(['#00aa00', '#0000aa'], $child->colors);
        $this->assertSame(['#00bb00', '#0000bb'], $child->gloomColors);
        $this->assertSame(ColorModel::Gradient, $child->colorModel);
    }

    public function test_no_color_mutates_when_every_chance_fails(): void
    {
        [$inheritance, $random] = $this->inheritance([self::MOTHER, self::NO_MUTATION, self::NO_MUTATION, 0, 0, self::NO_CHANGE]);

        $child = $inheritance->inherit($this->genes(colors: ['#ff0000'], gloom: ['#00ffff']), $this->genes());

        $this->assertSame(['#ff0000'], $child->colors);
        $this->assertSame(['#00ffff'], $child->gloomColors);
        $this->assertSame(0, $random->remaining());
    }

    public function test_a_normal_color_mutates_when_its_chance_succeeds(): void
    {
        // Mother picked; normal color mutates (hue +18, nothing else); gloom color does not.
        [$inheritance] = $this->inheritance([self::MOTHER, 0.05, 0.75, self::NO_CHANGE, self::NO_CHANGE, self::NO_MUTATION, 0, 0, self::NO_CHANGE]);

        $child = $inheritance->inherit($this->genes(colors: ['#ff0000'], gloom: ['#00ffff']), $this->genes());

        $this->assertSame(['#ff4d00'], $child->colors);
        $this->assertSame(['#00ffff'], $child->gloomColors);
    }

    public function test_gloom_colors_mutate_independently_of_normal_colors(): void
    {
        // Normal color does not mutate; gloom color mutates (hue +18).
        [$inheritance] = $this->inheritance([self::MOTHER, self::NO_MUTATION, 0.05, 0.75, self::NO_CHANGE, self::NO_CHANGE, 0, 0, self::NO_CHANGE]);

        $child = $inheritance->inherit($this->genes(colors: ['#ff0000'], gloom: ['#ff0000']), $this->genes());

        $this->assertSame(['#ff0000'], $child->colors);
        $this->assertSame(['#ff4d00'], $child->gloomColors);
    }

    public function test_every_color_of_a_gradient_mutates_independently(): void
    {
        // Two normal colors: the first mutates, the second does not. Two gloom colors: the first does not, the second mutates.
        [$inheritance, $random] = $this->inheritance([
            self::FATHER,
            0.05, 0.75, self::NO_CHANGE, self::NO_CHANGE, self::NO_MUTATION,
            self::NO_MUTATION, 0.05, 0.75, self::NO_CHANGE, self::NO_CHANGE,
            0, 0, self::NO_CHANGE,
        ]);

        $child = $inheritance->inherit(
            $this->genes(),
            $this->genes(ColorModel::Gradient, ['#ff0000', '#0000ff'], ['#ff0000', '#ff0000']),
        );

        $this->assertSame(['#ff4d00', '#0000ff'], $child->colors);
        $this->assertSame(['#ff0000', '#ff4d00'], $child->gloomColors);
        $this->assertSame(0, $random->remaining());
    }

    public function test_the_mesh_model_is_taken_from_a_parent(): void
    {
        // Version 1 has a single mesh model, so both parents are round and so is the child.
        // The test still checks that the choice consumes exactly one draw, in the documented position.
        [$inheritance, $random] = $this->inheritance([self::MOTHER, self::NO_MUTATION, self::NO_MUTATION, self::FATHER, 0, self::NO_CHANGE]);

        $child = $inheritance->inherit($this->genes(), $this->genes());

        $this->assertSame(MeshModel::Round, $child->meshModel);
        $this->assertSame(0, $random->remaining());
    }

    public function test_the_material_comes_from_either_parent(): void
    {
        $mother = $this->genes(material: MeshMaterialModel::Smooth);
        $father = $this->genes(material: MeshMaterialModel::Shiny);

        [$fromMother] = $this->inheritance([self::MOTHER, self::NO_MUTATION, self::NO_MUTATION, 0, 0.2, self::NO_CHANGE]);
        [$fromFather] = $this->inheritance([self::MOTHER, self::NO_MUTATION, self::NO_MUTATION, 0, 0.7, self::NO_CHANGE]);

        $this->assertSame(MeshMaterialModel::Smooth, $fromMother->inherit($mother, $father)->meshMaterialModel);
        $this->assertSame(MeshMaterialModel::Shiny, $fromFather->inherit($mother, $father)->meshMaterialModel);
    }

    public function test_the_material_is_independent_of_the_color_parent(): void
    {
        $mother = $this->genes(colors: ['#aa0000'], material: MeshMaterialModel::Smooth);
        $father = $this->genes(colors: ['#00aa00'], material: MeshMaterialModel::Barky);

        // Colors from the mother, material from the father.
        [$inheritance] = $this->inheritance([self::MOTHER, self::NO_MUTATION, self::NO_MUTATION, 0, self::FATHER, self::NO_CHANGE]);
        $child = $inheritance->inherit($mother, $father);

        $this->assertSame(['#aa0000'], $child->colors);
        $this->assertSame(MeshMaterialModel::Barky, $child->meshMaterialModel);
    }

    public function test_size_is_the_parents_average_with_the_documented_example(): void
    {
        // game-design.md section 9: mother 1.2, father 1.6, variation +5% -> 1.47.
        [$inheritance] = $this->inheritance([0.75]);

        $this->assertEqualsWithDelta(1.47, $inheritance->size(1.2, 1.6), 0.0000001);
    }

    public function test_size_without_variation_is_the_exact_average(): void
    {
        [$inheritance] = $this->inheritance([self::NO_CHANGE]);

        $this->assertSame(1.4, $inheritance->size(1.2, 1.6));
    }

    public function test_size_varies_by_ten_percent_at_most(): void
    {
        [$low] = $this->inheritance([0.0]);
        [$high] = $this->inheritance([0.9999999999]);

        $this->assertEqualsWithDelta(1.26, $low->size(1.2, 1.6), 0.0001);
        $this->assertEqualsWithDelta(1.54, $high->size(1.2, 1.6), 0.0001);
    }

    public function test_size_is_clamped_to_the_allowed_range(): void
    {
        [$capped] = $this->inheritance([0.9999999999]);
        [$floored] = $this->inheritance([0.0]);

        $this->assertSame(2.0, $capped->size(2.0, 2.0), 'Two maximum parents with +10% must stay at 2.0.');
        $this->assertSame(0.5, $floored->size(0.5, 0.5), 'Two minimum parents with -10% must stay at 0.5.');
    }

    public function test_size_variation_comes_from_the_settings(): void
    {
        [$inheritance] = $this->inheritance([0.9999999999], new GeneticsSettings(sizeVariation: 0.25));

        $this->assertEqualsWithDelta(1.25, $inheritance->size(1.0, 1.0), 0.0001);
    }

    public function test_the_same_script_always_gives_the_same_genes(): void
    {
        $script = [self::MOTHER, 0.05, 0.3, 0.8, 0.2, self::NO_MUTATION, 0, self::FATHER, 0.61];
        $mother = $this->genes(colors: ['#4488ff'], material: MeshMaterialModel::Smooth, size: 1.1);
        $father = $this->genes(colors: ['#ff8844'], material: MeshMaterialModel::Shiny, size: 1.7);

        [$first] = $this->inheritance($script);
        [$second] = $this->inheritance($script);

        $this->assertEquals($first->inherit($mother, $father), $second->inherit($mother, $father));
    }
}
