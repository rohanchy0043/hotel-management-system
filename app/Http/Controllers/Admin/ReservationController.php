<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ReservationConfirmation;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function create(): View
    {
        return view('admin.reservations.create', [
            'rooms' => Room::where('is_active', true)->whereNotIn('status', ['maintenance', 'out_of_service'])->orderBy('number')->get(),
            'guests' => User::whereHas('role', fn ($query) => $query->where('slug', 'guest'))->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, BookingService $bookings): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:20'],
        ]);
        $guest = User::with('role')->findOrFail($data['user_id']);
        if (! $guest->hasRole('guest')) {
            throw ValidationException::withMessages(['user_id' => 'Choose a guest account, not a staff account.']);
        }
        $reservation = $bookings->create(
            $guest,
            $data['room_id'],
            $data['check_in'],
            $data['check_out'],
            $data['guests'],
            $request->user(),
        );
        Mail::to($guest)->send(new ReservationConfirmation($reservation));

        return redirect()->route('admin.reservations.index')->with('status', 'Reservation created: '.$reservation->reference);
    }

    public function index(Request $request): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,confirmed,checked_in,checked_out,cancelled,no_show'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        if (($data['from'] ?? null) !== null
            && ($data['to'] ?? null) !== null
            && $data['to'] < $data['from']) {
            throw ValidationException::withMessages(['to' => 'The end date must be on or after the start date.']);
        }

        $reservations = Reservation::with(['user', 'room', 'payments'])
            ->when($data['q'] ?? null, fn ($query, $term) => $query->where(function ($search) use ($term) {
                $search->where('reference', 'like', '%'.$term.'%')
                    ->orWhere('guest_name', 'like', '%'.$term.'%')
                    ->orWhere('guest_email', 'like', '%'.$term.'%')
                    ->orWhereHas('user', fn ($users) => $users->where('name', 'like', '%'.$term.'%'));
            }))
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($data['from'] ?? null, fn ($query, $from) => $query->whereDate('check_in', '>=', $from))
            ->when($data['to'] ?? null, fn ($query, $to) => $query->whereDate('check_in', '<=', $to))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.reservations.index', compact('reservations'));
    }

    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        $status = $request->validate([
            'status' => ['required', 'in:confirmed,checked_in,checked_out,cancelled,no_show'],
        ])['status'];

        DB::transaction(function () use ($request, $reservation, $status) {
            $reservation = Reservation::with('room')->lockForUpdate()->findOrFail($reservation->id);
            $transitions = [
                'pending' => ['confirmed', 'cancelled', 'no_show'],
                'confirmed' => ['checked_in', 'cancelled', 'no_show'],
                'checked_in' => ['checked_out'],
                'checked_out' => [],
                'cancelled' => [],
                'no_show' => [],
            ];
            if (! in_array($status, $transitions[$reservation->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'That reservation status transition is not allowed.']);
            }
            if ($status === 'checked_in' && $reservation->check_in->isFuture()) {
                throw ValidationException::withMessages(['status' => 'The guest check-in date has not started yet.']);
            }
            if ($status === 'checked_in' && ! in_array($reservation->room->status, ['available', 'reserved'], true)) {
                throw ValidationException::withMessages(['status' => 'The assigned room must be available or reserved before check-in.']);
            }
            if ($status === 'checked_out') {
                $paid = $reservation->payments()->where('status', 'paid')->sum('amount');
                if ($paid < (float) $reservation->total) {
                    throw ValidationException::withMessages(['status' => 'Record the outstanding payment before checking out.']);
                }
            }

            $reservation->update([
                'status' => $status,
                'checked_in_at' => $status === 'checked_in' ? now() : $reservation->checked_in_at,
                'checked_out_at' => $status === 'checked_out' ? now() : $reservation->checked_out_at,
            ]);
            if ($status === 'checked_in') {
                $reservation->room->update(['status' => 'occupied']);
            } elseif ($status === 'checked_out') {
                $reservation->room->update(['status' => 'cleaning']);
                $reservation->room->housekeepingTasks()->create([
                    'task_type' => 'checkout_cleaning',
                    'status' => 'pending',
                    'created_by' => $request->user()->id,
                ]);
            }
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'reservation.status_changed',
                'subject_type' => Reservation::class,
                'subject_id' => $reservation->id,
                'metadata' => ['status' => $status],
            ]);
        });

        return back()->with('status', 'Reservation updated.');
    }

    public function payment(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'manager', 'receptionist'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000000'],
            'method' => ['required', 'in:cash,bank_transfer'],
        ]);

        DB::transaction(function () use ($data, $reservation) {
            $locked = Reservation::lockForUpdate()->findOrFail($reservation->id);
            $paid = $locked->payments()->where('status', 'paid')->sum('amount');
            $balance = (float) $locked->total - $paid;
            if ($data['amount'] > $balance) {
                throw ValidationException::withMessages(['amount' => 'Payment is greater than the outstanding balance.']);
            }

            Payment::create([
                'reservation_id' => $locked->id,
                'reference' => 'PAY-'.Str::upper(Str::random(10)),
                'amount' => $data['amount'],
                'method' => $data['method'],
                'status' => 'paid',
                'paid_at' => now(),
            ]);
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'payment.recorded',
                'subject_type' => Reservation::class,
                'subject_id' => $locked->id,
                'metadata' => ['amount' => $data['amount'], 'method' => $data['method']],
            ]);
        }, attempts: 3);

        return back()->with('status', 'Payment recorded.');
    }
}
