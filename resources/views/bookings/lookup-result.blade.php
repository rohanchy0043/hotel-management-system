@extends('layouts.site')
@section('title', 'Reservation details — StayEase')
@section('header_style', 'position:absolute;color:var(--ink)')
@section('content')
<main class="page-shell booking-page">
    <div class="container">
        <header class="booking-intro">
            <p class="eyebrow">Verified reservation</p>
            <h1>Your stay details.</h1>
            <p>Keep this reference for any questions about your reservation.</p>
        </header>
        <section class="booking-lookup-panel booking-result-panel" aria-labelledby="reservation-title">
            <div class="booking-result-heading">
                <div>
                    <p class="eyebrow">{{ $reservation->reference }} · {{ $reservation->room->type->name }}</p>
                    <h2 id="reservation-title">{{ $reservation->room->name }}</h2>
                </div>
                <span class="status {{ $reservation->status }}">{{ str_replace('_', ' ', $reservation->status) }}</span>
            </div>
            <dl class="stay-facts">
                <div><dt>Check in</dt><dd>{{ $reservation->check_in->format('M j, Y') }}</dd></div>
                <div><dt>Check out</dt><dd>{{ $reservation->check_out->format('M j, Y') }}</dd></div>
                <div><dt>Length of stay</dt><dd>{{ $reservation->nights }} {{ \Illuminate\Support\Str::plural('night', $reservation->nights) }}</dd></div>
                <div><dt>Guests</dt><dd>{{ $reservation->guests }} {{ \Illuminate\Support\Str::plural('guest', $reservation->guests) }}</dd></div>
            </dl>
            <div class="booking-result-total"><span>Total due at the hotel</span><strong>${{ number_format($reservation->total, 2) }}</strong></div>
            <p class="booking-note">Payment is collected by the hotel. This reservation lookup does not confirm that payment has been received.</p>
            <a class="change-room" href="{{ route('bookings.lookup') }}">Look up another reservation</a>
        </section>
    </div>
</main>
@endsection
