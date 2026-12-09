<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->range($request);
        $reservations = $this->reservations($from, $to);
        $payments = Payment::with(['reservation.user', 'reservation.room'])
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('paid_at')->get();

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'reservations' => $reservations,
            'payments' => $payments,
            'revenue' => $payments->sum('amount'),
            'cancellations' => $reservations->where('status', 'cancelled')->count(),
            'roomPerformance' => Room::with('type')
                ->withCount(['reservations' => fn ($query) => $query
                    ->whereBetween('check_in', [$from, $to])
                    ->whereNotIn('status', ['cancelled', 'no_show'])])
                ->withSum(['reservations as booked_value' => fn ($query) => $query
                    ->whereBetween('check_in', [$from, $to])
                    ->whereNotIn('status', ['cancelled', 'no_show'])], 'total')
                ->orderByDesc('reservations_count')->get(),
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $reservations = $this->reservations($from, $to);

        return response()->streamDownload(function () use ($reservations): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Reference', 'Guest', 'Email', 'Room', 'Check-in', 'Check-out', 'Status', 'Total', 'Paid']);
            foreach ($reservations as $reservation) {
                fputcsv($output, [
                    $reservation->reference,
                    $this->spreadsheetSafe($reservation->guest_name ?? $reservation->user?->name ?? 'Guest'),
                    $this->spreadsheetSafe($reservation->guest_email ?? $reservation->user?->email ?? ''),
                    $this->spreadsheetSafe($reservation->room->number.' '.$reservation->room->name),
                    $reservation->check_in->toDateString(),
                    $reservation->check_out->toDateString(),
                    $reservation->status,
                    $reservation->total,
                    $reservation->payments->where('status', 'paid')->sum('amount'),
                ]);
            }
            fclose($output);
        }, 'stayease-reservations-'.$from->toDateString().'-'.$to->toDateString().'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function pdf(Request $request)
    {
        [$from, $to] = $this->range($request);
        $reservations = $this->reservations($from, $to);
        $payments = Payment::with(['reservation.user', 'reservation.room'])
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('paid_at')->get();

        return Pdf::loadView('admin.reports.pdf', [
            'from' => $from,
            'to' => $to,
            'reservations' => $reservations,
            'payments' => $payments,
        ])->download('stayease-report-'.$from->toDateString().'-'.$to->toDateString().'.pdf');
    }

    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $from = Carbon::parse($data['from'] ?? today()->subDays(30)->toDateString())->startOfDay();
        $to = Carbon::parse($data['to'] ?? today()->toDateString())->endOfDay();
        if ($from->gt($to)) {
            throw ValidationException::withMessages(['to' => 'The report end date must be on or after the start date.']);
        }

        return [
            $from,
            $to,
        ];
    }

    private function reservations(Carbon $from, Carbon $to)
    {
        return Reservation::with(['user', 'room', 'payments'])
            ->whereBetween('check_in', [$from->toDateString(), $to->toDateString()])
            ->orderBy('check_in')->get();
    }

    private function spreadsheetSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
