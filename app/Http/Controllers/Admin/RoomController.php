<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Amenity;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        return view('admin.rooms.index', [
            'rooms' => Room::with('type')->orderBy('number')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.rooms.form', ['room' => new Room, 'types' => RoomType::orderBy('name')->get(), 'amenities' => Amenity::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $amenities = $data['amenities'] ?? [];
        unset($data['amenities']);
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = Storage::disk('public')->putFile('rooms', $request->file('cover_image'));
        }

        $room = Room::create($data);
        $room->amenities()->sync($amenities);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'room.created',
            'subject_type' => Room::class,
            'subject_id' => $room->id,
        ]);

        return redirect()->route('admin.rooms.index')->with('status', 'Room created.');
    }

    public function edit(Room $room): View
    {
        return view('admin.rooms.form', ['room' => $room->load('amenities'), 'types' => RoomType::orderBy('name')->get(), 'amenities' => Amenity::orderBy('name')->get()]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $data = $this->validated($request, $room);
        $amenities = $data['amenities'] ?? [];
        unset($data['amenities']);
        if ($request->hasFile('cover_image')) {
            if ($room->cover_image && ! str_starts_with($room->cover_image, 'http')) {
                Storage::disk('public')->delete($room->cover_image);
            }
            $data['cover_image'] = Storage::disk('public')->putFile('rooms', $request->file('cover_image'));
        }

        $room->update($data);
        $room->amenities()->sync($amenities);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'room.updated',
            'subject_type' => Room::class,
            'subject_id' => $room->id,
        ]);

        return redirect()->route('admin.rooms.index')->with('status', 'Room updated.');
    }

    private function validated(Request $request, ?Room $room = null): array
    {
        return $request->validate([
            'room_type_id' => ['required', 'exists:room_types,id'],
            'name' => ['required', 'string', 'max:120'],
            'number' => ['required', 'string', 'max:20', Rule::unique('rooms', 'number')->ignore($room?->id)],
            'description' => ['nullable', 'string', 'max:3000'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'bed_type' => ['required', 'string', 'max:60'],
            'price_per_night' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'status' => ['required', 'in:available,occupied,reserved,cleaning,maintenance,out_of_service'],
            'is_active' => ['nullable', 'boolean'],
            'cover_image' => ['nullable', 'image', 'max:5120'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', 'exists:amenities,id'],
        ]);
    }
}
