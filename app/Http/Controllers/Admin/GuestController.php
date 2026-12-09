<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $guests = User::with(['guestProfile', 'reservations' => fn ($query) => $query->latest()->limit(3)])
            ->whereHas('reservations')
            ->when($data['q'] ?? null, fn ($query, $term) => $query->where(function ($users) use ($term) {
                $users->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%');
            }))
            ->withCount('reservations')
            ->latest()->paginate(20)->withQueryString();
        $guestCheckoutReservations = Reservation::with('room')
            ->whereNull('user_id')
            ->whereNotNull('guest_email')
            ->when($data['q'] ?? null, fn ($query, $term) => $query->where(function ($reservations) use ($term) {
                $reservations->where('guest_name', 'like', '%'.$term.'%')
                    ->orWhere('guest_email', 'like', '%'.$term.'%')
                    ->orWhere('reference', 'like', '%'.$term.'%');
            }))
            ->latest('check_in')
            ->paginate(20, ['*'], 'guest_checkout_page')
            ->withQueryString();

        return view('admin.guests.index', compact('guests', 'guestCheckoutReservations'));
    }

    public function updateNotes(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->reservations()->exists(), 404);
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:3000']]);
        $profile = Guest::firstOrCreate(['user_id' => $user->id]);
        $profile->update($data);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'guest.notes_updated',
            'subject_type' => Guest::class,
            'subject_id' => $profile->id,
        ]);

        return back()->with('status', 'Guest notes updated.');
    }
}
