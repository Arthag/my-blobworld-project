<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_default_to_english_and_receive_translations(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
            ->where('locales', ['en', 'de'])
            ->where('translations', fn ($translations) => $translations['nav.login'] === 'Log in'));
    }

    public function test_guest_can_switch_language_and_it_is_kept_in_the_session(): void
    {
        $this->post('/locale', ['locale' => 'de'])->assertRedirect();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'de')
            ->where('translations', fn ($translations) => $translations['nav.login'] === 'Anmelden'));
    }

    public function test_signed_in_users_locale_is_saved_and_wins_over_the_session(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)->post('/locale', ['locale' => 'de']);
        $this->assertSame('de', $user->fresh()->locale);

        $this->actingAs($user->fresh())->withSession(['locale' => 'en'])->get('/blobs')
            ->assertInertia(fn (Assert $page) => $page->where('locale', 'de'));
    }

    public function test_unsupported_locales_are_rejected(): void
    {
        $this->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
    }

    public function test_every_english_ui_key_has_a_german_translation(): void
    {
        $english = Arr::dot(require lang_path('en/app.php'));
        $german = Arr::dot(require lang_path('de/app.php'));

        $this->assertSame([], array_values(array_diff(array_keys($english), array_keys($german))));
        $this->assertSame([], array_values(array_diff(array_keys($german), array_keys($english))));
    }
}
