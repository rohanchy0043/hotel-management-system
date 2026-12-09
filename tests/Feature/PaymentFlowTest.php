<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_staff_can_record_partial_payment_but_cannot_overcharge_the_reservation(): void
    {
        $guest = $this->guest();
        $staff = $this->staff();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->addDays(14)->toDateString(),
            today()->addDays(15)->toDateString(),
            1,
        );

        $this->actingAs($staff)
            ->post(route('admin.reservations.payment', $reservation), [
                'amount' => 50,
                'method' => 'cash',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'reservation_id' => $reservation->id,
            'amount' => 50,
            'status' => 'paid',
        ]);

        $this->post(route('admin.reservations.payment', $reservation), [
            'amount' => (float) $reservation->total - 49.99,
            'method' => 'bank_transfer',
        ])->assertSessionHasErrors([
            'amount' => 'Payment is greater than the outstanding balance.',
        ]);

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_guest_cannot_record_a_payment_through_the_staff_endpoint(): void
    {
        $guest = $this->guest('payment-guest@example.com');
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->addDays(20)->toDateString(),
            today()->addDays(21)->toDateString(),
            1,
        );

        $this->actingAs($guest)
            ->post(route('admin.reservations.payment', $reservation), [
                'amount' => 50,
                'method' => 'cash',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_amount_cannot_include_fractional_cents(): void
    {
        $guest = $this->guest();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->addDays(25)->toDateString(),
            today()->addDays(26)->toDateString(),
            1,
        );

        $this->actingAs($this->staff())
            ->post(route('admin.reservations.payment', $reservation), [
                'amount' => '50.001',
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
    }

    private function guest(string $email = 'payment-owner@example.com'): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->role()->associate(Role::where('slug', 'guest')->firstOrFail());
        $user->save();

        return $user;
    }

    private function staff(): User
    {
        $user = User::factory()->create(['email' => 'payment-staff@example.com']);
        $user->role()->associate(Role::where('slug', 'receptionist')->firstOrFail());
        $user->save();

        return $user;
    }
}
