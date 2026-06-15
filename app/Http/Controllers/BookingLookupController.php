<?php

namespace App\Http\Controllers;

use App\Mail\BookingLookupVerification;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class BookingLookupController extends Controller
{
    public function create(): View
    {
        return view('bookings.lookup');
    }

    public function sendVerification(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255'],
        ]);
        $email = mb_strtolower(trim($data['email']));
        $reservation = Reservation::with('user')
            ->where('reference', mb_strtoupper(trim($data['reference'])))
            ->first();
        $reservationEmail = $reservation?->guest_email ?? $reservation?->user?->email;

        if ($reservation !== null
            && is_string($reservationEmail)
            && hash_equals(mb_strtolower($reservationEmail), $email)) {
            $verificationUrl = URL::temporarySignedRoute(
                'bookings.lookup.show',
                now()->addMinutes(15),
                [
                    'reference' => $reservation->reference,
                    'emailHash' => hash('sha256', $email),
                ],
            );

            Mail::to($reservationEmail)->send(new BookingLookupVerification($verificationUrl));
        }

        return redirect()->route('bookings.lookup')->with(
            'status',
            'If those details match a reservation, we sent a verification link to the email address provided. The link expires in 15 minutes.',
        );
    }

    public function show(string $reference, string $emailHash): View
    {
        $reservation = Reservation::with(['user', 'room.type'])
            ->where('reference', mb_strtoupper($reference))
            ->firstOrFail();
        $email = $reservation->guest_email ?? $reservation->user?->email;

        abort_unless(
            is_string($email) && hash_equals(hash('sha256', mb_strtolower($email)), $emailHash),
            404,
        );

        return view('bookings.lookup-result', compact('reservation'));
    }
}
