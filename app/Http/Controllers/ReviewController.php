<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:20', 'max:1500'],
        ]);
        $reservation = Reservation::where('id', $data['reservation_id'])
            ->where('user_id', $request->user()->id)
            ->where('status', 'checked_out')
            ->firstOrFail();
        if (Review::where('reservation_id', $reservation->id)->exists()) {
            throw ValidationException::withMessages(['reservation_id' => 'A review has already been submitted for this stay.']);
        }

        Review::create([
            'reservation_id' => $reservation->id,
            'user_id' => $request->user()->id,
            'rating' => $data['rating'],
            'body' => $data['body'],
        ]);

        return back()->with('status', 'Thank you for sharing your experience. Your review will appear after it is approved.');
    }
}
