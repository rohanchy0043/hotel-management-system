<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\Review;
use App\Models\Room;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'hotel' => Hotel::with('amenities')->first(),
            'rooms' => Room::with(['type', 'amenities'])->where('is_active', true)->orderBy('price_per_night')->take(3)->get(),
            'maxGuestCount' => Room::where('is_active', true)->max('capacity') ?: 1,
            'reviews' => Review::with(['user', 'reservation'])
                ->where('is_published', true)
                ->whereHas('reservation', fn ($query) => $query->where('status', 'checked_out'))
                ->latest()->take(3)->get(),
        ]);
    }
}
