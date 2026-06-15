<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('Create your account.')
            ->assertSee('Creating an account is optional.')
            ->assertSee('data-password-toggle', false)
            ->assertDontSee("We'll ask you to verify your email so your bookings stay connected to you.");
    }

    public function test_login_and_registration_pages_link_to_each_other_and_preserve_redirect(): void
    {
        $redirect = '/bookings/create?room=1&check_in=2026-12-10&check_out=2026-12-12&guests=2';

        $this->get(route('login', ['redirect' => $redirect]))
            ->assertOk()
            ->assertSee(route('register', ['redirect' => $redirect]), false);

        $this->get(route('register', ['redirect' => $redirect]))
            ->assertOk()
            ->assertSee(route('login', ['redirect' => $redirect]), false);
    }

    public function test_new_users_can_register(): void
    {
        $initialSessionId = $this->app['session']->driver()->getId();
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('account.show', absolute: false));
        $this->assertNotSame($initialSessionId, $this->app['session']->driver()->getId());
    }

    public function test_registration_rejects_backslash_redirects_and_uses_the_guest_account(): void
    {
        $response = $this->post('/register', [
            'name' => 'Safe Redirect User',
            'email' => 'safe-redirect@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'redirect' => '/\\evil.example',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('account.show', absolute: false));
        $this->assertSame(
            'guest',
            User::where('email', 'safe-redirect@example.com')->firstOrFail()->role->slug,
        );
    }

    public function test_public_registration_cannot_create_or_assign_staff_roles(): void
    {
        $adminRole = Role::create(['name' => 'Administrator', 'slug' => 'admin']);

        $this->post('/register', [
            'name' => 'Public User',
            'email' => 'public@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => $adminRole->id,
        ])->assertRedirect(route('account.show', absolute: false));

        $user = User::where('email', 'public@example.com')->firstOrFail();
        $this->assertSame('guest', $user->role->slug);
        $this->actingAs($user)->get(route('admin.dashboard'))->assertRedirect(route('verification.notice'));
    }
}
