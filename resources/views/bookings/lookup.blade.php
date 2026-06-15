@extends('layouts.site')
@section('title', 'Find your booking — StayEase')
@section('header_style', 'position:absolute;color:var(--ink)')
@section('content')
<main class="page-shell booking-page">
    <div class="container">
        <header class="booking-intro">
            <p class="eyebrow">Your reservation</p>
            <h1>Find your booking.</h1>
            <p>Enter your reference and booking email. We’ll send a short-lived verification link before showing any stay details.</p>
        </header>
        <section class="booking-lookup-panel" aria-labelledby="lookup-title">
            <p class="eyebrow">Secure booking access</p>
            <h2 id="lookup-title">Look up a reservation</h2>
            <form method="POST" action="{{ route('bookings.lookup.send') }}" class="booking-contact-fields">
                @csrf
                <div class="field">
                    <label for="reference">Booking reference</label>
                    <input id="reference" name="reference" value="{{ old('reference') }}" maxlength="20" required autocomplete="off">
                </div>
                <div class="field">
                    <label for="email">Email used for booking</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email">
                </div>
                <button class="button" type="submit">Email me a verification link <span aria-hidden="true">→</span></button>
            </form>
            <p class="booking-note">For your privacy, we’ll show the same confirmation whether or not those details match a reservation.</p>
        </section>
    </div>
</main>
@endsection
