<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'check_in' => ['nullable', 'date', 'after_or_equal:today'],
            'check_out' => ['nullable', 'date', 'after:check_in'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
            'type' => ['nullable', 'string', 'exists:room_types,slug'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
            'amenities' => ['sometimes', 'array'],
            'amenities.*' => ['string', 'exists:amenities,slug'],
            'sort' => ['nullable', 'in:price_asc,price_desc'],
        ]);

        if ($request->filled('check_in') xor $request->filled('check_out')) {
            throw ValidationException::withMessages(['check_in' => 'Please choose both check-in and check-out dates.']);
        }

        $rooms = Room::query()->with(['type', 'amenities'])->where('is_active', true);
        if ($request->filled('check_in') && $request->filled('check_out')) {
            $rooms->availableFor($validated['check_in'], $validated['check_out']);
        }
        if ($request->filled('guests')) {
            $rooms->where('capacity', '>=', $validated['guests']);
        }
        if ($request->filled('type')) {
            $rooms->whereHas('type', fn ($query) => $query->where('slug', $validated['type']));
        }
        if ($request->filled('min_price')) {
            $rooms->where('price_per_night', '>=', $validated['min_price']);
        }
        if ($request->filled('max_price')) {
            $rooms->where('price_per_night', '<=', $validated['max_price']);
        }
        foreach ($request->input('amenities', []) as $amenity) {
            $rooms->whereHas('amenities', fn ($query) => $query->where('slug', $amenity));
        }
        $rooms->orderBy('price_per_night', $request->input('sort') === 'price_desc' ? 'desc' : 'asc');

        return view('rooms.index', [
            'rooms' => $rooms->paginate(9)->withQueryString(),
            'types' => RoomType::orderBy('name')->get(),
            'amenities' => Amenity::whereHas('rooms')->orderBy('name')->get(),
            'maxGuestCount' => Room::where('is_active', true)->max('capacity') ?: 1,
        ]);
    }

    public function show(Room $room): View
    {
        abort_unless($room->is_active, 404);
        $room->load(['type', 'amenities', 'images']);

        return view('rooms.show', compact('room'));
    }
}
