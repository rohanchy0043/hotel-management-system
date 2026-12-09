<?php

namespace Tests\Feature;

use App\Mail\BookingLookupVerification;
use App\Mail\ReservationConfirmation;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_landing_page_and_room_search_use_seeded_inventory(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('A little room');
        $this->get(route('rooms.index'))
            ->assertOk()
            ->assertSee('Courtyard Deluxe')
            ->assertSee('Garden Suite')
            ->assertSee('Choose room dates');
    }

    public function test_public_guest_selectors_match_the_largest_active_room_capacity(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('3 guests')
            ->assertDontSee('4 guests');

        $this->get(route('rooms.index'))
            ->assertOk()
            ->assertSee('id="filter-guests"', false)
            ->assertSee('max="3"', false);
    }

    public function test_guest_can_create_a_booking_and_receive_a_confirmation_email(): void
    {
        Mail::fake();
        $guest = $this->guest();
        $room = Room::firstOrFail();
        $checkIn = today()->addDays(14)->toDateString();
        $checkOut = today()->addDays(16)->toDateString();

        $this->actingAs($guest)->post(route('bookings.store'), [
            'room_id' => $room->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 2,
        ])->assertRedirect(route('account.show'));

        $reservation = Reservation::firstOrFail();
        $this->assertSame(2, $reservation->nights);
        $this->assertSame('pending', $reservation->status);
        $this->assertSame(319.0, (float) $reservation->total);
        $this->assertNotNull($reservation->invoice);
        Mail::assertSent(ReservationConfirmation::class);
        Mail::assertSent(ReservationConfirmation::class, fn ($mail) => $mail->hasTo($guest->email));
        $this->actingAs($guest)->get(route('invoices.download', $reservation->invoice->number))
            ->assertDownload($reservation->invoice->number.'.pdf');
    }

    public function test_customer_can_book_without_an_account_and_verify_booking_lookup_by_email(): void
    {
        Mail::fake();
        $room = Room::firstOrFail();
        $checkIn = today()->addDays(18)->toDateString();
        $checkOut = today()->addDays(20)->toDateString();
        $email = 'walk-in@example.com';

        $this->post(route('bookings.store'), [
            'room_id' => $room->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 2,
            'guest_name' => 'Walk In',
            'guest_email' => $email,
            'guest_phone' => '+977 555 0100',
        ])->assertRedirect(route('bookings.lookup'));

        $reservation = Reservation::firstOrFail();
        $this->assertNull($reservation->user_id);
        $this->assertSame('Walk In', $reservation->guest_name);
        $this->assertSame($email, $reservation->guest_email);
        Mail::assertSent(ReservationConfirmation::class, fn ($mail) => $mail->hasTo($email));

        $this->post(route('bookings.lookup.send'), [
            'reference' => strtolower($reservation->reference),
            'email' => $email,
        ])->assertRedirect(route('bookings.lookup'));
        $verificationUrl = null;
        Mail::assertSent(BookingLookupVerification::class, function ($mail) use (&$verificationUrl, $email): bool {
            $verificationUrl = $mail->verificationUrl;

            return $mail->hasTo($email) && str_contains($mail->verificationUrl, hash('sha256', $email));
        });

        $this->get($verificationUrl)
            ->assertOk()
            ->assertSee($reservation->reference)
            ->assertSee($room->name);

        $this->get(route('bookings.lookup.show', [
            'reference' => $reservation->reference,
            'emailHash' => hash('sha256', $email),
        ]))->assertForbidden();
    }

    public function test_booking_lookup_does_not_send_a_link_for_a_wrong_email_and_links_expire(): void
    {
        Mail::fake();
        $user = $this->guest('lookup-owner@example.com');
        $reservation = app(BookingService::class)->create(
            $user,
            Room::firstOrFail()->id,
            today()->addDays(22)->toDateString(),
            today()->addDays(24)->toDateString(),
            1,
        );

        $this->post(route('bookings.lookup.send'), [
            'reference' => $reservation->reference,
            'email' => 'wrong@example.com',
        ])->assertRedirect(route('bookings.lookup'));
        Mail::assertNothingSent();

        $expiredUrl = URL::temporarySignedRoute(
            'bookings.lookup.show',
            now()->subMinute(),
            [
                'reference' => $reservation->reference,
                'emailHash' => hash('sha256', 'lookup-owner@example.com'),
            ],
        );
        $this->get($expiredUrl)->assertForbidden();
    }

    public function test_booking_service_rejects_an_overlapping_reservation(): void
    {
        $guest = $this->guest();
        $room = Room::firstOrFail();
        $checkIn = today()->addDays(20)->toDateString();
        $checkOut = today()->addDays(23)->toDateString();
        $service = app(BookingService::class);

        $service->create($guest, $room->id, $checkIn, $checkOut, 2);

        try {
            $service->create($guest, $room->id, $checkIn, $checkOut, 1);
            $this->fail('An overlapping room reservation should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('room', $exception->errors());
        }
    }

    public function test_guest_cannot_book_more_people_than_the_room_can_accommodate(): void
    {
        $guest = $this->guest();
        $room = Room::firstOrFail();

        $this->actingAs($guest)
            ->post(route('bookings.store'), [
                'room_id' => $room->id,
                'check_in' => today()->addDays(28)->toDateString(),
                'check_out' => today()->addDays(30)->toDateString(),
                'guests' => $room->capacity + 1,
            ])
            ->assertSessionHasErrors([
                'guests' => 'The selected room does not have capacity for this party.',
            ]);

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_rooms_under_housekeeping_are_not_available_for_same_day_arrival(): void
    {
        $room = Room::firstOrFail();
        $room->update(['status' => 'cleaning']);

        $this->get(route('rooms.index', [
            'check_in' => today()->toDateString(),
            'check_out' => today()->addDay()->toDateString(),
            'guests' => 1,
        ]))->assertOk()->assertDontSee('Courtyard Deluxe');

        $guest = $this->guest();
        try {
            app(BookingService::class)->create(
                $guest,
                $room->id,
                today()->toDateString(),
                today()->addDay()->toDateString(),
                1,
            );
            $this->fail('A room being cleaned must not be booked for a same-day arrival.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('room', $exception->errors());
        }
    }

    public function test_guest_cannot_cancel_another_guests_reservation(): void
    {
        $owner = $this->guest('owner@example.com');
        $other = $this->guest('other@example.com');
        $reservation = app(BookingService::class)->create(
            $owner,
            Room::firstOrFail()->id,
            today()->addDays(30)->toDateString(),
            today()->addDays(32)->toDateString(),
            1,
        );

        $this->actingAs($other)->post(route('bookings.cancel', $reservation->reference))->assertNotFound();
        $this->assertSame('pending', $reservation->fresh()->status);
    }

    public function test_guest_can_cancel_an_owned_upcoming_reservation(): void
    {
        $guest = $this->guest();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->addDays(35)->toDateString(),
            today()->addDays(37)->toDateString(),
            1,
        );

        $this->actingAs($guest)->post(route('bookings.cancel', $reservation->reference))
            ->assertRedirect(route('account.show'));
        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_guest_cannot_cancel_a_reservation_after_check_in(): void
    {
        $guest = $this->guest();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->toDateString(),
            today()->addDays(2)->toDateString(),
            1,
        );
        $reservation->update(['status' => 'checked_in']);

        $this->actingAs($guest)
            ->post(route('bookings.cancel', $reservation->reference))
            ->assertSessionHasErrors([
                'reservation' => 'This reservation can no longer be cancelled online. Please contact the hotel.',
            ]);

        $this->assertSame('checked_in', $reservation->fresh()->status);
    }

    public function test_guest_account_offers_a_review_for_a_completed_stay(): void
    {
        $guest = $this->guest();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->subDays(3)->toDateString(),
            today()->subDay()->toDateString(),
            1,
        );
        $reservation->update(['status' => 'checked_out']);

        $this->actingAs($guest)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('Submit review');
    }

    public function test_guest_account_hides_the_review_form_after_a_review_is_submitted(): void
    {
        $guest = $this->guest();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->subDays(3)->toDateString(),
            today()->subDay()->toDateString(),
            1,
        );
        $reservation->update(['status' => 'checked_out']);
        Review::create([
            'reservation_id' => $reservation->id,
            'user_id' => $guest->id,
            'rating' => 5,
            'body' => 'A restful stay and thoughtful service.',
        ]);

        $this->actingAs($guest)
            ->get(route('account.show'))
            ->assertOk()
            ->assertDontSee('Submit review');
    }

    public function test_guest_account_shows_paid_amount_and_remaining_balance(): void
    {
        $guest = $this->guest();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->addDays(8)->toDateString(),
            today()->addDays(10)->toDateString(),
            1,
        );
        Payment::create([
            'reservation_id' => $reservation->id,
            'reference' => 'PAY-PARTIAL-001',
            'amount' => 100,
            'method' => 'cash',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($guest)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('Paid $100.00')
            ->assertSee('Balance due $219.00');
    }

    public function test_guest_account_paginates_reservation_history(): void
    {
        $guest = $this->guest('history@example.com');
        $room = Room::firstOrFail();
        $bookings = app(BookingService::class);
        for ($offset = 0; $offset < 11; $offset++) {
            $checkInOffset = 100 + ($offset * 2);
            $bookings->create(
                $guest,
                $room->id,
                today()->addDays($checkInOffset)->toDateString(),
                today()->addDays($checkInOffset + 1)->toDateString(),
                1,
            );
        }

        $this->actingAs($guest)
            ->get(route('account.show'))
            ->assertOk()
            ->assertViewHas('reservations', fn ($reservations): bool => $reservations->count() === 10 && $reservations->hasMorePages());

        $this->get(route('account.show', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('reservations', fn ($reservations): bool => $reservations->count() === 1 && ! $reservations->hasMorePages());
    }

    public function test_guest_can_download_only_their_own_paid_payment_receipt(): void
    {
        $guest = $this->guest('receipt-owner@example.com');
        $otherGuest = $this->guest('other-receipt-owner@example.com');
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->addDays(11)->toDateString(),
            today()->addDays(12)->toDateString(),
            1,
        );
        $payment = Payment::create([
            'reservation_id' => $reservation->id,
            'reference' => 'PAY-RECEIPT-001',
            'amount' => 100,
            'method' => 'cash',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($guest)
            ->get(route('payments.receipt', $payment))
            ->assertDownload('PAY-RECEIPT-001.pdf');

        $this->actingAs($otherGuest)
            ->get(route('payments.receipt', $payment))
            ->assertNotFound();
    }

    public function test_guest_cannot_download_a_receipt_for_an_unpaid_payment(): void
    {
        $guest = $this->guest('unpaid-receipt@example.com');
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->addDays(13)->toDateString(),
            today()->addDays(14)->toDateString(),
            1,
        );
        $payment = Payment::create([
            'reservation_id' => $reservation->id,
            'reference' => 'PAY-RECEIPT-PENDING',
            'amount' => 100,
            'method' => 'cash',
            'status' => 'pending',
        ]);

        $this->actingAs($guest)
            ->get(route('payments.receipt', $payment))
            ->assertNotFound();
    }

    public function test_date_search_excludes_booked_rooms_and_booking_preview_is_available(): void
    {
        $guest = $this->guest();
        $room = Room::firstOrFail();
        $checkIn = today()->addDays(40)->toDateString();
        $checkOut = today()->addDays(42)->toDateString();
        app(BookingService::class)->create($guest, $room->id, $checkIn, $checkOut, 1);

        $this->get(route('rooms.index', ['check_in' => $checkIn, 'check_out' => $checkOut, 'guests' => 1]))
            ->assertOk()
            ->assertDontSee('Courtyard Deluxe')
            ->assertSee('Garden Suite')
            ->assertSee('Reserve these dates');

        $reviewDetails = [
            'room' => $room->id,
            'check_in' => today()->addDays(50)->toDateString(),
            'check_out' => today()->addDays(52)->toDateString(),
            'guests' => 1,
        ];

        $this->get(route('bookings.create', $reviewDetails))->assertOk()
            ->assertSee('Confirm reservation')
            ->assertSee('1 guest')
            ->assertSee('$319.00');
        $this->actingAs($guest)->get(route('bookings.create', $reviewDetails))->assertOk()
            ->assertSee('Confirm reservation')
            ->assertSee('$319.00');
    }

    public function test_admin_can_record_payment_check_in_and_check_out(): void
    {
        $guest = $this->guest();
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->role()->associate(Role::where('slug', 'admin')->firstOrFail());
        $admin->save();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->toDateString(),
            today()->addDay()->toDateString(),
            1,
        );

        $this->actingAs($admin)->post(route('admin.reservations.payment', $reservation), [
            'amount' => $reservation->total,
            'method' => 'cash',
        ])->assertRedirect();
        $payment = $reservation->payments()->firstOrFail();
        $this->get(route('payments.receipt', $payment))->assertDownload($payment->reference.'.pdf');
        $this->patch(route('admin.reservations.update', $reservation), ['status' => 'confirmed'])->assertRedirect();
        $this->patch(route('admin.reservations.update', $reservation), ['status' => 'checked_in'])->assertRedirect();
        $this->patch(route('admin.reservations.update', $reservation), ['status' => 'checked_out'])->assertRedirect();

        $this->assertSame('checked_out', $reservation->fresh()->status);
        $this->assertSame('cleaning', $reservation->room->fresh()->status);
        $this->assertDatabaseHas('housekeeping_tasks', ['room_id' => $reservation->room_id, 'status' => 'pending']);
    }

    public function test_admin_cannot_check_in_a_guest_while_the_assigned_room_is_being_cleaned(): void
    {
        $guest = $this->guest();
        $admin = $this->admin();
        $room = Room::firstOrFail();
        $reservation = app(BookingService::class)->create(
            $guest,
            $room->id,
            today()->toDateString(),
            today()->addDay()->toDateString(),
            1,
        );
        $room->update(['status' => 'cleaning']);
        $reservation->update(['status' => 'confirmed']);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.update', $reservation), ['status' => 'checked_in'])
            ->assertSessionHasErrors([
                'status' => 'The assigned room must be available or reserved before check-in.',
            ]);

        $this->assertSame('confirmed', $reservation->fresh()->status);
        $this->assertSame('cleaning', $room->fresh()->status);
    }

    public function test_admin_cannot_check_out_a_guest_with_an_outstanding_balance(): void
    {
        $guest = $this->guest();
        $admin = $this->admin();
        $room = Room::firstOrFail();
        $reservation = app(BookingService::class)->create(
            $guest,
            $room->id,
            today()->toDateString(),
            today()->addDay()->toDateString(),
            1,
        );
        $reservation->update(['status' => 'checked_in']);
        $room->update(['status' => 'occupied']);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.update', $reservation), ['status' => 'checked_out'])
            ->assertSessionHasErrors([
                'status' => 'Record the outstanding payment before checking out.',
            ]);

        $this->assertSame('checked_in', $reservation->fresh()->status);
        $this->assertSame('occupied', $room->fresh()->status);
        $this->assertDatabaseCount('housekeeping_tasks', 0);
    }

    public function test_dashboard_occupancy_excludes_rooms_out_of_service(): void
    {
        $rooms = Room::orderBy('id')->take(3)->get();
        $rooms[0]->update(['status' => 'occupied']);
        $rooms[1]->update(['status' => 'maintenance']);
        $rooms[2]->update(['status' => 'out_of_service']);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('occupancy', 100);
    }

    public function test_dashboard_lists_guests_due_to_check_out_today(): void
    {
        $guest = $this->guest('departing-guest@example.com');
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->subDay()->toDateString(),
            today()->toDateString(),
            1,
        );
        $reservation->update(['status' => 'checked_in']);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee("Today's departures", false)
            ->assertSee($guest->name)
            ->assertViewHas('checkOuts', fn ($checkOuts): bool => $checkOuts->contains('id', $reservation->id));
    }

    public function test_guest_cannot_access_administration_but_admin_can(): void
    {
        $guest = $this->guest();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($guest)->get(route('admin.dashboard'))->assertForbidden();

        $admin = User::factory()->create(['email' => 'dashboard-admin@example.com']);
        $admin->role()->associate(Role::where('slug', 'admin')->firstOrFail());
        $admin->save();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Front desk overview');
    }

    public function test_reservation_calendar_and_reports_use_real_reservation_records(): void
    {
        $guest = $this->guest();
        $checkIn = today()->addDays(3)->toDateString();
        $checkOut = today()->addDays(5)->toDateString();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            $checkIn,
            $checkOut,
            1,
        );
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson(route('admin.calendar.events', ['start' => today()->toDateString(), 'end' => today()->addDays(10)->toDateString()]))
            ->assertOk()
            ->assertJsonFragment(['id' => $reservation->id, 'start' => $checkIn, 'end' => $checkOut]);

        $range = ['from' => $checkIn, 'to' => $checkOut];
        $this->get(route('admin.reports.index', $range))->assertOk()->assertSee($reservation->reference);
        $this->get(route('admin.reports.csv', $range))->assertDownload('stayease-reservations-'.$checkIn.'-'.$checkOut.'.csv');
        $this->get(route('admin.reports.pdf', $range))->assertDownload('stayease-report-'.$checkIn.'-'.$checkOut.'.pdf');
    }

    public function test_room_performance_excludes_cancelled_and_no_show_reservations(): void
    {
        $guest = $this->guest();
        $room = Room::firstOrFail();
        $cancelledReservation = app(BookingService::class)->create(
            $guest,
            $room->id,
            today()->addDays(12)->toDateString(),
            today()->addDays(13)->toDateString(),
            1,
        );
        $cancelledReservation->update(['status' => 'cancelled']);
        $noShowReservation = app(BookingService::class)->create(
            $guest,
            $room->id,
            today()->addDays(15)->toDateString(),
            today()->addDays(16)->toDateString(),
            1,
        );
        $noShowReservation->update(['status' => 'no_show']);
        $activeReservation = app(BookingService::class)->create(
            $guest,
            $room->id,
            today()->addDays(20)->toDateString(),
            today()->addDays(21)->toDateString(),
            1,
        );

        $this->actingAs($this->admin())
            ->get(route('admin.reports.index', [
                'from' => today()->addDays(10)->toDateString(),
                'to' => today()->addDays(30)->toDateString(),
            ]))
            ->assertOk()
            ->assertViewHas('roomPerformance', function ($roomPerformance) use ($room, $activeReservation): bool {
                $reportedRoom = $roomPerformance->firstWhere('id', $room->id);

                return $reportedRoom !== null
                    && $reportedRoom->reservations_count === 1
                    && (float) $reportedRoom->booked_value === (float) $activeReservation->total;
            });
    }

    public function test_admin_can_filter_reservations_by_arrival_date(): void
    {
        $guest = $this->guest();
        $room = Room::firstOrFail();
        $included = app(BookingService::class)->create(
            $guest,
            $room->id,
            today()->addDays(101)->toDateString(),
            today()->addDays(102)->toDateString(),
            1,
        );
        $excluded = app(BookingService::class)->create(
            $guest,
            $room->id,
            today()->addDays(110)->toDateString(),
            today()->addDays(111)->toDateString(),
            1,
        );

        $this->actingAs($this->admin())
            ->get(route('admin.reservations.index', [
                'from' => today()->addDays(100)->toDateString(),
                'to' => today()->addDays(105)->toDateString(),
            ]))
            ->assertOk()
            ->assertSee($included->reference)
            ->assertDontSee($excluded->reference);
    }

    public function test_admin_reservation_filter_rejects_a_reversed_arrival_date_range(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.reservations.index', [
                'from' => today()->addDays(20)->toDateString(),
                'to' => today()->addDays(10)->toDateString(),
            ]))
            ->assertSessionHasErrors([
                'to' => 'The end date must be on or after the start date.',
            ]);
    }

    public function test_admin_can_assign_staff_roles_and_manage_guest_notes(): void
    {
        $guest = $this->guest('stays@example.com');
        app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->addDays(60)->toDateString(),
            today()->addDays(62)->toDateString(),
            1,
        );
        $admin = $this->admin();
        $staff = User::factory()->create(['email' => 'reception@example.com']);

        $this->actingAs($admin)->get(route('admin.guests.index'))->assertOk()->assertSee($guest->name);
        $this->patch(route('admin.guests.notes.update', $guest), ['notes' => 'Prefers a quiet room.'])->assertRedirect();
        $this->assertDatabaseHas('guests', ['user_id' => $guest->id, 'notes' => 'Prefers a quiet room.']);

        $this->patch(route('admin.staff.role.update', $staff), [
            'role_id' => Role::where('slug', 'receptionist')->value('id'),
        ])->assertRedirect();
        $this->assertSame('receptionist', $staff->fresh()->role->slug);
    }

    public function test_admin_guest_directory_includes_accountless_guest_reservations(): void
    {
        Mail::fake();
        $room = Room::firstOrFail();
        $this->post(route('bookings.store'), [
            'room_id' => $room->id,
            'check_in' => today()->addDays(80)->toDateString(),
            'check_out' => today()->addDays(82)->toDateString(),
            'guests' => 1,
            'guest_name' => 'Walk In Guest',
            'guest_email' => 'walkin-directory@example.com',
            'guest_phone' => '+977 555 0140',
        ])->assertRedirect(route('bookings.lookup'));

        $this->actingAs($this->admin())
            ->get(route('admin.guests.index', ['q' => 'walkin-directory@example.com']))
            ->assertOk()
            ->assertSee('Guest checkout reservations')
            ->assertSee('Walk In Guest')
            ->assertSee('walkin-directory@example.com')
            ->assertSee(Reservation::firstOrFail()->reference);
    }

    public function test_only_admin_can_create_staff_accounts_and_new_staff_must_verify_email(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $role = Role::where('slug', 'receptionist')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'New Receptionist',
            'email' => 'new-receptionist@example.com',
            'phone' => '+977 555 0101',
            'role_id' => $role->id,
        ])->assertRedirect();

        $staff = User::where('email', 'new-receptionist@example.com')->firstOrFail();
        $this->assertSame('receptionist', $staff->role->slug);
        $this->assertNull($staff->email_verified_at);
        Notification::assertSentTo($staff, VerifyEmail::class);
        Notification::assertSentTo($staff, ResetPassword::class);

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertRedirect(route('verification.notice'));

        $guest = $this->guest('no-staff@example.com');
        $this->actingAs($guest)->post(route('admin.staff.store'), [
            'name' => 'Unauthorized',
            'email' => 'unauthorized-staff@example.com',
            'role_id' => $role->id,
        ])->assertForbidden();
    }

    public function test_front_desk_can_create_a_reservation_for_a_guest(): void
    {
        Mail::fake();
        $guest = $this->guest('walkin@example.com');
        $admin = $this->admin();
        $room = Room::firstOrFail();
        $checkIn = today()->addDays(70)->toDateString();
        $checkOut = today()->addDays(72)->toDateString();

        $this->actingAs($admin)->post(route('admin.reservations.store'), [
            'user_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 1,
        ])->assertRedirect(route('admin.reservations.index'));

        $reservation = Reservation::firstOrFail();
        $this->assertSame($guest->id, $reservation->user_id);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'subject_type' => Reservation::class,
            'subject_id' => $reservation->id,
        ]);
        Mail::assertSent(ReservationConfirmation::class);
    }

    private function guest(string $email = 'guest@example.com'): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->role()->associate(Role::where('slug', 'guest')->firstOrFail());
        $user->save();

        return $user;
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->role()->associate(Role::where('slug', 'admin')->firstOrFail());
        $admin->save();

        return $admin;
    }
}
