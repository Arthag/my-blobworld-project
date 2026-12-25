<?php

namespace Tests\Feature;

use App\Enums\BlobGender;
use App\Enums\FruitType;
use App\Enums\GrowthStage;
use App\Enums\HabitatType;
use App\Enums\MeshMaterialModel;
use App\Exceptions\BlobMoveException;
use App\Exceptions\BlobReleaseException;
use App\Exceptions\BreedingException;
use App\Exceptions\OfferException;
use App\Exceptions\ShopException;
use App\Models\Habitat;
use App\Models\Item;
use App\Models\User;
use App\Services\Achievements\Achievement;
use App\Support\TranslationBundle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Inertia\Testing\AssertableInertia as Assert;
use ReflectionClass;
use Tests\TestCase;

/**
 * Milestone 11: both language catalogs are complete and consistent, and the language selection works.
 * docs/architecture.md ("Localization") explains how to add a translation.
 */
class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    /** Groups that must be complete in both languages, with every key of the English file. */
    private const GROUPS = ['app', 'achievements', 'auth', 'blobs', 'breeding', 'community', 'habitats', 'items', 'pagination', 'passwords', 'release', 'shop'];

    /** The validation rules the application can trigger (see the validators in app/Http). */
    private const VALIDATION_KEYS = [
        'required', 'string', 'integer', 'numeric', 'email', 'in', 'unique', 'confirmed', 'lowercase',
        'min.string', 'min.numeric', 'max.string', 'max.numeric',
        'password.letters', 'password.mixed', 'password.numbers', 'password.symbols', 'password.uncompromised',
    ];

    /** @return array<string, string> */
    private function catalog(string $locale, string $group): array
    {
        return Arr::dot(require lang_path("{$locale}/{$group}.php"));
    }

    /** @return list<string> the placeholder names of a message, e.g. ":count" and ":max" */
    private function placeholders(string $text): array
    {
        preg_match_all('/:([A-Za-z_]+)/', $text, $matches);

        return collect($matches[1])->map(fn ($name) => strtolower($name))->unique()->sort()->values()->all();
    }

    // ---- catalogs --------------------------------------------------------------------------

    public function test_both_languages_have_the_same_files_and_keys(): void
    {
        foreach (self::GROUPS as $group) {
            $this->assertFileExists(lang_path("en/{$group}.php"));
            $this->assertFileExists(lang_path("de/{$group}.php"), "German file {$group}.php is missing");
            $english = array_keys($this->catalog('en', $group));
            $german = array_keys($this->catalog('de', $group));

            $this->assertSame([], array_values(array_diff($english, $german)), "{$group}: keys missing in German");
            $this->assertSame([], array_values(array_diff($german, $english)), "{$group}: German keys unknown in English");
        }
    }

    public function test_the_validation_rules_the_application_uses_exist_in_both_languages(): void
    {
        $english = $this->catalog('en', 'validation');
        $german = $this->catalog('de', 'validation');

        foreach (self::VALIDATION_KEYS as $key) {
            $this->assertArrayHasKey($key, $english);
            $this->assertArrayHasKey($key, $german, "German validation message for {$key} is missing");
        }
        foreach (array_keys(array_filter($english, fn ($v, $k) => str_starts_with($k, 'attributes.'), ARRAY_FILTER_USE_BOTH)) as $key) {
            $this->assertArrayHasKey($key, $german, "German attribute name {$key} is missing");
        }
    }

    public function test_no_german_message_is_empty_or_an_untranslated_copy(): void
    {
        // Texts that are legitimately the same in both languages: proper names, loanwords and pure formatting.
        $sameInBoth = [
            'app.nav.shop', 'app.nav.community', 'app.community.title', 'app.shop.title', 'app.community.publish_blob',
            'app.languages.en', 'app.languages.de', 'app.auth.name', 'app.growth.baby',
            'app.habitat.occupancy', 'app.field.occupancy', 'app.nursery.occupancy', 'app.achievements.progress',
        ];

        $copies = [];
        foreach (self::GROUPS as $group) {
            $english = $this->catalog('en', $group);
            foreach ($this->catalog('de', $group) as $key => $text) {
                $this->assertNotSame('', trim($text), "{$group}.{$key} is empty");
                if ($text === $english[$key] && preg_match('/[A-Za-z]{3,}/', $text)) {
                    $copies[] = "{$group}.{$key}";
                }
            }
        }

        $this->assertSame([], array_values(array_diff($copies, $sameInBoth)), 'These German texts are copies of the English text');
    }

    public function test_german_messages_use_the_same_placeholders_as_english(): void
    {
        foreach (array_diff(self::GROUPS, ['pagination']) as $group) {
            $german = $this->catalog('de', $group);
            foreach ($this->catalog('en', $group) as $key => $text) {
                $this->assertSame($this->placeholders($text), $this->placeholders($german[$key]), "{$group}.{$key}: placeholders differ");
            }
        }
    }

    public function test_every_server_error_reason_has_a_message_in_both_languages(): void
    {
        $exceptions = [
            BreedingException::class => 'breeding.errors',
            BlobMoveException::class => 'habitats.errors',
            BlobReleaseException::class => 'release.errors',
            OfferException::class => 'community.errors',
            ShopException::class => 'shop.errors',
        ];

        foreach (['en', 'de'] as $locale) {
            foreach ($exceptions as $class => $prefix) {
                foreach ((new ReflectionClass($class))->getConstants() as $name => $reason) {
                    $this->assertTrue(trans()->hasForLocale("{$prefix}.{$reason}", $locale), "{$locale}: {$prefix}.{$reason} ({$class}::{$name})");
                }
            }
        }
    }

    public function test_game_content_is_translated_by_stable_identifiers(): void
    {
        foreach (['en', 'de'] as $locale) {
            foreach (Achievement::cases() as $achievement) {
                $this->assertTrue(trans()->hasForLocale("achievements.{$achievement->value}.name", $locale), "{$locale} achievement {$achievement->value}");
                $this->assertTrue(trans()->hasForLocale("achievements.{$achievement->value}.description", $locale));
            }
            foreach (FruitType::cases() as $fruit) {
                $this->assertTrue(trans()->hasForLocale("items.fruit_{$fruit->value}.name", $locale), "{$locale} fruit {$fruit->value}");
                $this->assertTrue(trans()->hasForLocale("items.fruit_{$fruit->value}.description", $locale));
            }
            $this->assertTrue(trans()->hasForLocale('shop.products.blob_box.name', $locale));
            $this->assertTrue(trans()->hasForLocale('shop.products.blob_box.description', $locale));
        }
        // Identifiers are never translated.
        $this->assertSame('huge_blob', Achievement::HugeBlob->value);
        $this->assertSame('fruit_blue_moon', Item::forFruit(FruitType::BlueMoon)->key);
    }

    // ---- the React side --------------------------------------------------------------------

    /** Keys that React builds from a prefix and an enum value, and the values it can build them from. */
    private function dynamicKeys(): array
    {
        $cases = fn (string $enum) => array_map(fn ($case) => $case->value, $enum::cases());

        return [
            'gender.' => $cases(BlobGender::class),
            'growth.' => $cases(GrowthStage::class),
            'material.' => $cases(MeshMaterialModel::class),
            'habitat.' => $cases(HabitatType::class),
            'lock.' => ['released', 'breeding', 'offered', 'nursery_not_adult'],
            'breeding.block.' => ['released', 'already_breeding', 'not_adult', 'not_in_box'],
            'breeding.pick_' => $cases(BlobGender::class),
            'breeding.none_' => $cases(BlobGender::class),
            'languages.' => config('blobworld.locales'),
        ];
    }

    public function test_every_key_used_in_the_react_code_exists_in_both_languages(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('js')));
        $literal = [];
        $dynamic = [];

        foreach ($files as $file) {
            if (! preg_match('/\.tsx?$/', $file->getFilename()) || str_contains($file->getPathname(), 'Prototype') || str_contains($file->getPathname(), 'prototype') || str_contains($file->getFilename(), '.test.')) {
                continue;
            }
            $source = file_get_contents($file->getPathname());
            // t('a.b'), tc('a.b', ...) and t(`a.${x}`); also the "label: 'nav.x'" entries of the navigation.
            preg_match_all('/\bt[c]?\(\s*\'([a-z_]+(?:\.[a-z_]+)+)\'/', $source, $m1);
            preg_match_all('/label:\s*\'([a-z_]+\.[a-z_]+)\'/', $source, $m2);
            preg_match_all('/\bt[c]?\(\s*`([a-z_.]+)\$\{/', $source, $m3);
            $literal = array_merge($literal, $m1[1], $m2[1]);
            $dynamic = array_merge($dynamic, $m3[1]);
        }

        $this->assertNotEmpty($literal);
        foreach (['en', 'de'] as $locale) {
            $bundle = $this->bundle($locale);
            foreach (array_unique($literal) as $key) {
                $this->assertArrayHasKey($key, $bundle, "{$locale}: React uses the missing key {$key}");
            }
            foreach ($this->dynamicKeys() as $prefix => $values) {
                foreach ($values as $value) {
                    $this->assertArrayHasKey($prefix.$value, $bundle, "{$locale}: missing {$prefix}{$value}");
                }
            }
        }
        // A new dynamic key in the code must be added to dynamicKeys() above so that its values are checked.
        foreach (array_unique($dynamic) as $prefix) {
            $this->assertArrayHasKey($prefix, $this->dynamicKeys(), "Add the dynamic key prefix {$prefix} to this test");
        }
    }

    /** @return array<string, string> what React receives for the locale */
    private function bundle(string $locale): array
    {
        $previous = App::getLocale();
        App::setLocale($locale);
        $bundle = TranslationBundle::forCurrentLocale();
        App::setLocale($previous);

        return $bundle;
    }

    // ---- placeholders and plurals ----------------------------------------------------------

    public function test_placeholders_are_filled_in_both_languages(): void
    {
        $this->assertSame('Release Bluppy?', __('app.release.title', ['name' => 'Bluppy'], 'en'));
        $this->assertSame('Bluppy freilassen?', __('app.release.title', ['name' => 'Bluppy'], 'de'));
        $this->assertSame('Page 2 of 5', __('app.community.page', ['page' => 2, 'last' => 5], 'en'));
        $this->assertSame('Seite 2 von 5', __('app.community.page', ['page' => 2, 'last' => 5], 'de'));
    }

    public function test_plural_forms_work_in_both_languages(): void
    {
        $cases = [
            'en' => ['coins.count' => [1 => '1 coin', 0 => '0 coins', 2 => '2 coins', 10 => '10 coins'], 'blobs.age' => [1 => '1 day old', 3 => '3 days old']],
            'de' => ['coins.count' => [1 => '1 Münze', 0 => '0 Münzen', 2 => '2 Münzen', 10 => '10 Münzen'], 'blobs.age' => [1 => '1 Tag alt', 3 => '3 Tage alt']],
        ];
        foreach ($cases as $locale => $keys) {
            foreach ($keys as $key => $expected) {
                foreach ($expected as $count => $text) {
                    $this->assertSame($text, trans_choice("app.{$key}", $count, ['count' => $count], $locale), "{$locale} {$key} {$count}");
                }
            }
        }

        $this->assertSame('You own 1 Blob Box.', trans_choice('app.shop.owned', 1, ['count' => 1], 'en'));
        $this->assertSame('Du besitzt 3 Blob-Boxen.', trans_choice('app.shop.owned', 3, ['count' => 3], 'de'));
        $this->assertSame('Dir fehlt noch 1 Münze.', trans_choice('app.shop.need_coins', 1, ['count' => 1], 'de'));
        $this->assertSame('You need 5 more coins.', trans_choice('app.shop.need_coins', 5, ['count' => 5], 'en'));
        $this->assertSame('3 / 10 Blobs', trans_choice('app.field.occupancy', 10, ['occupied' => 3, 'capacity' => 10], 'en'));
        $this->assertSame('0 / 1 Blob', trans_choice('app.nursery.occupancy', 1, ['occupied' => 0, 'capacity' => 1], 'de'));
    }

    // ---- language selection ----------------------------------------------------------------

    public function test_the_page_language_attribute_follows_the_selected_language(): void
    {
        $this->get('/login')->assertSee('<html lang="en"', false);
        $this->post('/locale', ['locale' => 'de']);
        $this->get('/login')->assertSee('<html lang="de"', false);
    }

    public function test_switching_the_language_returns_to_the_same_page(): void
    {
        $this->from('/login')->post('/locale', ['locale' => 'de'])->assertRedirect('/login');

        $user = User::factory()->create(['locale' => 'en']);
        $this->actingAs($user)->from('/shop')->post('/locale', ['locale' => 'de'])->assertRedirect('/shop');
    }

    public function test_the_choice_of_a_guest_survives_refreshes_and_pages(): void
    {
        $this->post('/locale', ['locale' => 'de']);

        foreach (['/', '/login', '/register', '/'] as $url) {
            $this->get($url)->assertInertia(fn (Assert $page) => $page->where('locale', 'de'));
        }
    }

    public function test_a_signed_in_choice_is_saved_and_used_on_the_next_login(): void
    {
        $user = User::factory()->create(['locale' => 'en', 'password' => 'secret-pass-1']);
        $this->actingAs($user)->post('/locale', ['locale' => 'de']);
        $this->assertSame('de', $user->fresh()->locale);

        auth()->logout();
        $this->flushSession();
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1']);
        $this->get('/blobs')->assertInertia(fn (Assert $page) => $page->where('locale', 'de'));
    }

    public function test_a_guests_choice_is_kept_when_registering(): void
    {
        $this->post('/locale', ['locale' => 'de']);
        $this->post('/register', [
            'name' => 'Neu', 'email' => 'neu@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ]);

        $this->assertSame('de', User::where('email', 'neu@example.com')->firstOrFail()->locale);
    }

    public function test_unsupported_locales_fall_back_to_the_default_language(): void
    {
        // A value that is no longer (or never was) supported, in the session or on the user, falls back to English.
        $this->withSession(['locale' => 'fr'])->get('/')->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));

        $user = User::factory()->create();
        $user->forceFill(['locale' => 'xx'])->save();
        $this->actingAs($user)->get('/blobs')->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));

        $this->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->post('/locale', [])->assertSessionHasErrors('locale');
    }

    public function test_missing_german_keys_fall_back_to_english(): void
    {
        App::setLocale('de');
        // 'validation.uuid' is not translated into German (it can never be triggered); the English text is used.
        $this->assertSame('The :attribute field must be a valid UUID.', __('validation.uuid'));
    }

    // ---- representative pages --------------------------------------------------------------

    public function test_the_pages_render_in_both_languages(): void
    {
        $expected = [
            'en' => ['nav.breeding' => 'Breeding', 'nav.community' => 'Community', 'nav.achievements' => 'Achievements', 'coins.count' => '{1} :count coin|[0,*] :count coins'],
            'de' => ['nav.breeding' => 'Zucht', 'nav.community' => 'Community', 'nav.achievements' => 'Erfolge', 'coins.count' => '{1} :count Münze|[0,*] :count Münzen'],
        ];

        foreach ($expected as $locale => $strings) {
            $user = User::factory()->create(['locale' => $locale]);
            Habitat::query()->create(['user_id' => $user->id, 'type' => HabitatType::Nursery, 'capacity' => 3, 'position' => 1]);

            foreach (['/blobs', '/breeding', '/community', '/shop', '/achievements', '/inventory', '/boxes', '/field'] as $url) {
                $this->actingAs($user)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
                    ->where('locale', $locale)
                    ->where('translations', function ($translations) use ($strings) {
                        foreach ($strings as $key => $text) {
                            if (($translations[$key] ?? null) !== $text) {
                                return false;
                            }
                        }

                        return true;
                    }));
            }
        }
    }

    public function test_server_messages_and_game_content_follow_the_language(): void
    {
        $german = User::factory()->create(['locale' => 'de']);
        $this->actingAs($german)->get('/achievements')->assertInertia(fn (Assert $page) => $page
            ->where('achievements.0.name', 'Riesen-Blob'));

        $english = User::factory()->create(['locale' => 'en']);
        $this->actingAs($english)->get('/achievements')->assertInertia(fn (Assert $page) => $page
            ->where('achievements.0.name', 'Huge Blob'));
    }
}
