<?php

namespace App\Http\Controllers;

use App\Mail\ReservationConfirmation;
use App\Models\ActivityLog;
use App\Models\Room;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(Request $request, BookingService $bookings): View
    {
        $validated = $request->validate([
            'room' => ['required', 'integer', 'exists:rooms,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:20'],
        ]);
        $room = Room::with(['type', 'amenities'])->findOrFail($validated['room']);
        abort_unless($room->is_active && $validated['guests'] <= $room->capacity, 422, 'This room cannot accommodate your party.');
        if (! Room::query()->availableFor($validated['check_in'], $validated['check_out'])->whereKey($room->id)->exists()) {
            throw ValidationException::withMessages(['room' => 'This room is no longer available for those dates. Please choose another room.']);
        }

        $quote = $bookings->quote($room, $validated['check_in'], $validated['check_out']);

        return view('bookings.create', [
            ...$validated,
            'room' => $room,
            'customer' => $request->user()?->hasRole('guest') ? $request->user() : null,
            ...$quote,
        ]);
    }

    public function store(Request $request, BookingService $bookings): RedirectResponse
    {
        $customer = $request->user()?->hasRole('guest') ? $request->user() : null;
        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:20'],
            'guest_name' => [$customer === null ? 'required' : 'nullable', 'string', 'max:255'],
            'guest_email' => [$customer === null ? 'required' : 'nullable', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
        ]);

        $reservation = $bookings->create(
            $customer,
            $validated['room_id'],
            $validated['check_in'],
            $validated['check_out'],
            $validated['guests'],
            guestDetails: [
                'name' => $customer?->name ?? $validated['guest_name'],
                'email' => $customer?->email ?? mb_strtolower($validated['guest_email']),
                'phone' => $customer?->phone ?? ($validated['guest_phone'] ?? null),
            ],
        );

        Mail::to($reservation->guest_email)->send(new ReservationConfirmation($reservation));

        if ($customer !== null) {
            return redirect()->route('account.show')->with('status', 'Reservation received. Your reference is '.$reservation->reference.'.');
        }

        return redirect()->route('bookings.lookup')->with(
            'status',
            'Reservation received. Your reference is '.$reservation->reference.'. Check your email for confirmation and secure booking lookup.',
        );
    }

    public function cancel(Request $request, string $reference): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:500']])['reason'] ?? null;

        DB::transaction(function () use ($request, $reference, $reason): void {
            $reservation = $request->user()->reservations()
                ->where('reference', $reference)
                ->lockForUpdate()
                ->firstOrFail();
            if (! in_array($reservation->status, ['pending', 'confirmed'], true) || $reservation->check_in->isPast()) {
                throw ValidationException::withMessages(['reservation' => 'This reservation can no longer be cancelled online. Please contact the hotel.']);
            }

            $reservation->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
            ]);
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'reservation.cancelled',
                'subject_type' => $reservation::class,
                'subject_id' => $reservation->id,
                'metadata' => ['reference' => $reservation->reference],
            ]);
        });

        return redirect()->route('account.show')->with('status', 'Reservation cancelled.');
    }
}
