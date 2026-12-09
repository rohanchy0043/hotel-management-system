@extends('layouts.site')
@section('title', 'My account — StayEase')
@section('header_style', 'position:absolute;color:var(--ink)')
@section('content')
<main class="page-shell">
    <div class="container">
        <div class="account-header"><div><p class="eyebrow">Your StayEase</p><h1 style="font:400 44px var(--serif);margin:0">Welcome, {{ $user->name }}.</h1><p style="color:var(--muted);margin:8px 0 0">{{ $user->email }} @unless($user->hasVerifiedEmail()) · <a class="text-link" href="{{ route('verification.notice') }}">Verify your email</a>@endunless</p></div><a class="text-link" href="{{ route('profile.edit') }}">Edit profile →</a></div>
        @if ($user->hasRole('admin', 'manager', 'receptionist'))<p><a class="button" href="{{ route('admin.dashboard') }}">Open hotel administration</a></p>@endif
        <div class="account-header" style="margin-top:42px"><div><p class="eyebrow">Your stays</p><h2 style="margin:0;font:400 30px var(--serif)">Reservations & history</h2></div><a class="text-link" href="{{ route('rooms.index') }}">Find another stay →</a></div>
        <div class="account-list">
            @forelse ($reservations as $reservation)
                <article class="account-booking">
                    <div class="account-booking-top"><div><p class="eyebrow" style="margin-bottom:5px">{{ $reservation->reference }} · Room {{ $reservation->room->number }}</p><h3>{{ $reservation->room->name }}</h3><p style="margin:5px 0;color:var(--muted);font-size:12px">{{ $reservation->check_in->format('M j, Y') }} — {{ $reservation->check_out->format('M j, Y') }} · {{ $reservation->nights }} nights · {{ $reservation->guests }} guests</p></div><span class="status {{ $reservation->status }}">{{ str_replace('_', ' ', $reservation->status) }}</span></div>
                    <div class="account-booking-actions"><span style="font-size:12px">Total ${{ number_format($reservation->total, 2) }} · Paid ${{ number_format($reservation->paidAmount(), 2) }} · Balance due ${{ number_format($reservation->balanceDue(), 2) }}</span>
                        @if ($reservation->invoice)<a class="text-link" href="{{ route('invoices.download', $reservation->invoice->number) }}">Download invoice →</a>@endif
                        @if (in_array($reservation->status, ['pending', 'confirmed']) && $reservation->check_in->isFuture())
                            <form method="POST" action="{{ route('bookings.cancel', $reservation->reference) }}" onsubmit="return confirm('Cancel this reservation?')">@csrf<button type="submit">Cancel reservation</button></form>
                        @endif
                        @if ($reservation->status === 'checked_out' && $reservation->review === null)
                            <form method="POST" action="{{ route('reviews.store') }}" style="display:flex;gap:8px;align-items:center">@csrf<input type="hidden" name="reservation_id" value="{{ $reservation->id }}"><select name="rating" required aria-label="Rating"><option value="">Rating</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}">{{ $i }} stars</option>@endfor</select><input name="body" placeholder="Share a few words (20+ characters)" minlength="20" maxlength="1500" required><button type="submit">Submit review</button></form>
                        @endif
                    </div>
                    @if ($reservation->payments->isNotEmpty())<p style="margin:12px 0 0;color:var(--muted);font-size:11px">Payments: @foreach($reservation->payments as $payment){{ strtoupper($payment->method) }} ${{ number_format($payment->amount,2) }} ({{ $payment->status }})@if($payment->status === 'paid') · <a class="text-link" href="{{ route('payments.receipt', $payment) }}">Receipt</a>@endif @if(!$loop->last), @endif @endforeach</p>@endif
                </article>
            @empty
                <div class="booking-panel"><h2>No reservations just yet.</h2><p>Your next unhurried stay is a few clicks away.</p><a class="button" href="{{ route('rooms.index') }}">Explore our rooms</a></div>
            @endforelse
        </div>
        {{ $reservations->links('pagination::simple-tailwind') }}
    </div>
</main>
@endsection
