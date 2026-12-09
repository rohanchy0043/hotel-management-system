<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function events(Request $request): JsonResponse
    {
        $range = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
        ]);
        $start = substr($range['start'], 0, 10);
        $end = substr($range['end'], 0, 10);
        $colors = [
            'pending' => '#a48a56',
            'confirmed' => '#65705a',
            'checked_in' => '#526d73',
            'checked_out' => '#8b8c81',
            'cancelled' => '#9b5b4b',
            'no_show' => '#786a68',
        ];
        $events = Reservation::with(['room', 'user'])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('check_in', '<', $end)
            ->where('check_out', '>', $start)
            ->get()
            ->map(fn (Reservation $reservation) => [
                'id' => $reservation->id,
                'title' => $reservation->room->number.' · '.($reservation->guest_name ?? $reservation->user?->name ?? 'Guest'),
                'start' => $reservation->check_in->toDateString(),
                'end' => $reservation->check_out->toDateString(),
                'url' => route('admin.reservations.index', ['q' => $reservation->reference]),
                'backgroundColor' => $colors[$reservation->status] ?? '#65705a',
                'borderColor' => $colors[$reservation->status] ?? '#65705a',
                'extendedProps' => ['status' => $reservation->status, 'reference' => $reservation->reference],
            ]);

        return response()->json($events);
    }

    public function __invoke(): View
    {
        $today = today()->toDateString();
        $monthStart = now()->startOfMonth();
        $operationalRooms = Room::where('is_active', true)
            ->whereNotIn('status', ['maintenance', 'out_of_service'])
            ->count();
        $occupiedRooms = Room::where('is_active', true)->where('status', 'occupied')->count();

        return view('admin.dashboard', [
            'rooms' => Room::where('is_active', true)->count(),
            'available' => Room::availableFor($today, today()->addDay()->toDateString())->count(),
            'occupied' => $occupiedRooms,
            'reserved' => Reservation::whereDate('check_in', '<=', $today)
                ->whereDate('check_out', '>', $today)
                ->whereIn('status', ['pending', 'confirmed'])->count(),
            'checkIns' => Reservation::with(['room', 'user'])->whereDate('check_in', $today)->whereIn('status', ['pending', 'confirmed'])->get(),
            'checkOuts' => Reservation::with(['room', 'user'])->whereDate('check_out', $today)->where('status', 'checked_in')->get(),
            'reservations' => Reservation::with(['room', 'user'])->latest()->take(8)->get(),
            'totalReservations' => Reservation::count(),
            'monthlyRevenue' => DB::table('payments')->where('status', 'paid')->where('paid_at', '>=', $monthStart)->sum('amount'),
            'pendingPayments' => Reservation::with('payments')
                ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                ->get()
                ->filter(fn (Reservation $reservation) => $reservation->payments->where('status', 'paid')->sum('amount') < (float) $reservation->total)
                ->count(),
            'occupancy' => (int) round($occupiedRooms / max($operationalRooms, 1) * 100),
            'chartLabels' => collect(range(5, 0))->map(fn ($offset) => now()->subMonths($offset)->format('M'))->values(),
            'chartValues' => collect(range(5, 0))->map(fn ($offset) => (float) DB::table('payments')
                ->where('status', 'paid')
                ->whereBetween('paid_at', [now()->subMonths($offset)->startOfMonth(), now()->subMonths($offset)->endOfMonth()])
                ->sum('amount'))->values(),
        ]);
    }
}
