<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Welcome back.')
            ->assertSee('data-password-toggle', false)
            ->assertDontSee('You can book a stay without creating an account.')
            ->assertDontSee('Just looking?')
            ->assertDontSee('Private, secure sign in');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('account.show', absolute: false));
    }

    public function test_successful_login_redirects_staff_to_their_work_dashboard(): void
    {
        $managerRole = Role::create(['name' => 'Manager', 'slug' => 'manager']);
        $manager = User::factory()->create();
        $manager->role()->associate($managerRole);
        $manager->save();
        $housekeepingRole = Role::create(['name' => 'Housekeeping', 'slug' => 'housekeeping']);
        $housekeeper = User::factory()->create();
        $housekeeper->role()->associate($housekeepingRole);
        $housekeeper->save();

        $this->post('/login', [
            'email' => $manager->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->post('/logout');

        $this->post('/login', [
            'email' => $housekeeper->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.housekeeping.index', absolute: false));
    }

    public function test_login_preserves_booking_return_paths_and_rejects_backslash_redirects(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'redirect' => '/bookings/create?room=1',
        ])->assertRedirect('/bookings/create?room=1');

        $this->post('/logout');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'redirect' => '/\\evil.example',
        ])->assertRedirect(route('account.show', absolute: false));

        $this->post('/logout');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'redirect' => '/%5c%5cevil.example',
        ])->assertRedirect(route('account.show', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $email = 'throttle@example.com';
        $this->travelTo(now()->startOfSecond());

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors(['email' => trans('auth.failed')]);
        }

        $this->post('/login', [
            'email' => $email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'email' => trans('auth.throttle', ['seconds' => 60, 'minutes' => 1]),
        ]);

        $this->assertGuest();
        RateLimiter::clear(mb_strtolower($email).'|127.0.0.1');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
