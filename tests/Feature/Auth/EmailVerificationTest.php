<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Services\BookingService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verified_customer_can_access_their_existing_guest_checkout_bookings(): void
    {
        $this->seed();
        $email = 'returning-guest@example.com';
        $user = User::factory()->unverified()->create(['email' => $email]);
        $user->role()->associate(Role::where('slug', 'guest')->firstOrFail());
        $user->save();
        $checkIn = today()->addDays(30)->toDateString();
        $checkOut = today()->addDays(32)->toDateString();

        $reservation = app(BookingService::class)->create(
            null,
            Room::firstOrFail()->id,
            $checkIn,
            $checkOut,
            2,
            guestDetails: ['name' => 'Returning Guest', 'email' => $email],
        );
        $this->assertNull($reservation->user_id);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );

        $this->actingAs($user)->get($verificationUrl)
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertSame($user->id, $reservation->fresh()->user_id);
        $this->get(route('account.show'))->assertOk()->assertSee($reservation->reference);
        $this->get(route('invoices.download', $reservation->invoice->number))
            ->assertDownload($reservation->invoice->number.'.pdf');
        $this->post(route('bookings.cancel', $reservation->reference))
            ->assertRedirect(route('account.show'));
        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_email_verification_does_not_claim_guest_bookings_for_staff_accounts(): void
    {
        $this->seed();
        $email = 'staff-with-guest-booking@example.com';
        $staff = User::factory()->unverified()->create(['email' => $email]);
        $staff->role()->associate(Role::where('slug', 'admin')->firstOrFail());
        $staff->save();
        $reservation = app(BookingService::class)->create(
            null,
            Room::firstOrFail()->id,
            today()->addDays(35)->toDateString(),
            today()->addDays(37)->toDateString(),
            1,
            guestDetails: ['name' => 'Staff Personal Stay', 'email' => $email],
        );

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $staff->id, 'hash' => sha1($staff->email)],
        );

        $this->actingAs($staff)->get($verificationUrl)
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertNull($reservation->fresh()->user_id);
    }
}
