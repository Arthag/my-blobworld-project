<?php

namespace Tests\Feature;

use App\Enums\HabitatType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registrationData(array $overrides = []): array
    {
        return [
            'name' => 'Pat Player',
            'email' => 'pat@example.com',
            'password' => 'a-long-secret-1',
            'password_confirmation' => 'a-long-secret-1',
            ...$overrides,
        ];
    }

    public function test_registration_creates_the_account_logs_in_and_creates_starter_habitats(): void
    {
        $this->post('/register', $this->registrationData())->assertRedirect('/blobs');

        $user = User::where('email', 'pat@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);

        $habitats = $user->habitats()->get();
        $this->assertCount(3, $habitats->where('type', HabitatType::BlobBox));
        $this->assertCount(1, $habitats->where('type', HabitatType::Nursery));
        $this->assertCount(1, $habitats->where('type', HabitatType::OpenField));
        $this->assertTrue($habitats->where('type', HabitatType::BlobBox)->every(fn ($h) => $h->capacity === 1));
        $this->assertSame(10, $habitats->firstWhere('type', HabitatType::OpenField)->capacity);
        $this->assertSame(3, $habitats->firstWhere('type', HabitatType::Nursery)->capacity);
        $this->assertSame(0, $user->blobs()->count(), 'New players get no Blobs: the number is an open design question.');
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', $this->registrationData(['email' => 'taken@example.com']))
            ->assertSessionHasErrors('email');
        $this->post('/register', $this->registrationData(['password_confirmation' => 'different']))
            ->assertSessionHasErrors('password');
        $this->post('/register', $this->registrationData(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_registration_stores_the_guest_locale(): void
    {
        $this->withSession(['locale' => 'de'])->post('/register', $this->registrationData());

        $this->assertSame('de', User::where('email', 'pat@example.com')->firstOrFail()->locale);
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/blobs');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/blobs')->assertRedirect('/login');
    }

    public function test_signed_in_users_skip_login_and_landing_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/login')->assertRedirect('/blobs');
        $this->get('/register')->assertRedirect('/blobs');
        $this->get('/')->assertRedirect('/blobs');
    }

    public function test_auth_pages_render(): void
    {
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
        $this->get('/register')->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
    }
}
