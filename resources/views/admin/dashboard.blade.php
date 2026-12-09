<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Hotel overview — StayEase</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="admin-body"><div class="admin-shell">
    <aside class="admin-side"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>STAYEASE</span></a><p class="admin-label">Front desk</p><nav class="admin-nav"><a class="active" href="{{ route('admin.dashboard') }}">Overview</a><a href="{{ route('admin.reservations.index') }}">Reservations</a><a href="{{ route('admin.guests.index') }}">Guests</a>@can('manage-inventory')<a href="{{ route('admin.rooms.index') }}">Rooms</a>@endcan<a href="{{ route('admin.housekeeping.index') }}">Housekeeping</a>@can('manage-reports')<a href="{{ route('admin.reports.index') }}">Reports</a>@endcan @if(auth()->user()->hasRole('admin'))<a href="{{ route('admin.reviews.index') }}">Guest reviews</a>@endif @can('manage-staff')<a href="{{ route('admin.staff.index') }}">Staff</a>@endcan <a href="{{ route('account.show') }}">Guest account</a><a href="{{ route('home') }}">View website</a></nav><p class="admin-label">Signed in</p><div style="font-size:12px;padding:0 10px">{{ auth()->user()->name }}</div><form method="POST" action="{{ route('logout') }}" style="padding:18px 10px">@csrf<button class="button button-outline" style="min-height:36px;font-size:9px">Sign out</button></form></aside>
    <main class="admin-main">
        <div class="admin-top"><div><p class="eyebrow" style="margin-bottom:4px">StayEase Kathmandu</p><h1>Front desk overview</h1></div><span style="font-size:12px;color:var(--muted)">{{ now()->format('l, F j, Y') }}</span></div>
        @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
        <div class="metric-grid">
            <div class="metric"><span>Active rooms</span><strong>{{ $rooms }}</strong></div><div class="metric"><span>Available inventory</span><strong>{{ $available }}</strong></div><div class="metric"><span>Occupied rooms</span><strong>{{ $occupied }}</strong></div><div class="metric"><span>Today's occupancy</span><strong>{{ $occupancy }}%</strong></div>
            <div class="metric"><span>Reserved today</span><strong>{{ $reserved }}</strong></div><div class="metric"><span>Today's arrivals</span><strong>{{ $checkIns->count() }}</strong></div><div class="metric"><span>Today's departures</span><strong>{{ $checkOuts->count() }}</strong></div><div class="metric"><span>Pending payments</span><strong>{{ $pendingPayments }}</strong></div>
            <div class="metric"><span>Total reservations</span><strong>{{ $totalReservations }}</strong></div><div class="metric"><span>Paid revenue this month</span><strong>${{ number_format($monthlyRevenue, 2) }}</strong></div>
        </div>
        <div class="admin-columns">
            <section class="admin-panel"><h2>Paid revenue · last 6 months</h2><canvas height="125" data-revenue-chart data-labels="{{ $chartLabels->toJson() }}" data-values="{{ $chartValues->toJson() }}"></canvas></section>
            <section class="admin-panel"><h2>Today's arrivals</h2>@forelse($checkIns as $arrival)<p style="padding:9px 0;border-bottom:1px solid var(--line);font-size:12px"><strong>{{ $arrival->guest_name ?? $arrival->user?->name ?? 'Guest' }}</strong> · {{ $arrival->room->name }}<br><span style="color:var(--muted)">{{ $arrival->reference }} · {{ $arrival->guests }} guests</span></p>@empty<p style="color:var(--muted);font-size:12px">No arrivals scheduled for today.</p>@endforelse</section>
        </div>
        <section class="admin-panel" style="margin-bottom:15px"><div class="admin-top" style="margin-bottom:8px"><h2>Today's departures</h2><a class="text-link" href="{{ route('admin.reservations.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()]) }}">View all →</a></div>
            @forelse($checkOuts as $departure)
                <p style="padding:9px 0;border-bottom:1px solid var(--line);font-size:12px"><strong>{{ $departure->guest_name ?? $departure->user?->name ?? 'Guest' }}</strong> · Room {{ $departure->room->number }}<br><span style="color:var(--muted)">{{ $departure->reference }} · {{ $departure->room->name }}</span></p>
            @empty
                <p style="color:var(--muted);font-size:12px">No departures scheduled for today.</p>
            @endforelse
        </section>
        <section class="admin-panel" style="margin-bottom:15px"><h2>Reservation calendar</h2><div data-reservation-calendar data-events-url="{{ route('admin.calendar.events') }}"></div></section>
        <section class="admin-panel"><div class="admin-top" style="margin-bottom:8px"><h2>Recent reservations</h2><a class="text-link" href="{{ route('admin.reservations.index') }}">All reservations →</a></div><div class="table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Guest</th><th>Room</th><th>Stay</th><th>Total</th><th>Status</th></tr></thead><tbody>
            @forelse($reservations as $reservation)<tr><td>{{ $reservation->reference }}</td><td>{{ $reservation->guest_name ?? $reservation->user?->name ?? 'Guest' }}</td><td>{{ $reservation->room->number }} · {{ $reservation->room->name }}</td><td>{{ $reservation->check_in->format('M j') }} – {{ $reservation->check_out->format('M j') }}</td><td>${{ number_format($reservation->total,2) }}</td><td><span class="status {{ $reservation->status }}">{{ str_replace('_',' ',$reservation->status) }}</span></td></tr>@empty<tr><td colspan="6">No reservations in the database yet.</td></tr>@endforelse
        </tbody></table></div></section>
    </main>
</div></body></html>
