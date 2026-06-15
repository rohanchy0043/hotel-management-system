@extends('layouts.site')
@section('title', 'Review your reservation — StayEase')
@section('header_style', 'position:absolute;color:var(--ink)')
@section('content')
<main class="page-shell booking-page">
    <div class="container">
        <header class="booking-intro">
            <p class="eyebrow">Your reservation</p>
            <h1>Review your stay.</h1>
            <p>Check the details and estimated total before you continue.</p>
        </header>

        <ol class="booking-steps" aria-label="Booking progress">
            <li><span>01</span> Choose a room</li>
            <li aria-current="step"><span>02</span> Review your stay</li>
            <li><span>03</span> Confirm</li>
        </ol>

        <div class="booking-layout">
            <section class="stay-card" aria-labelledby="stay-room-name">
                <div class="stay-photo">
                    <img src="{{ $room->cover_image_url ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=1200&q=80' }}" alt="{{ $room->name }}">
                </div>
                <div class="stay-details">
                    <p class="eyebrow">{{ $room->type->name }} · Up to {{ $room->capacity }} guests</p>
                    <h2 id="stay-room-name">{{ $room->name }}</h2>
                    <p class="stay-description">{{ $room->description }}</p>
                    @if ($room->amenities->isNotEmpty())
                        <ul class="stay-amenities" aria-label="Room amenities">
                            @foreach ($room->amenities as $amenity)
                                <li>{{ $amenity->name }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <dl class="stay-facts">
                        <div>
                            <dt>Check in</dt>
                            <dd>{{ \Illuminate\Support\Carbon::parse($check_in)->format('M j, Y') }}</dd>
                        </div>
                        <div>
                            <dt>Check out</dt>
                            <dd>{{ \Illuminate\Support\Carbon::parse($check_out)->format('M j, Y') }}</dd>
                        </div>
                        <div>
                            <dt>Length of stay</dt>
                            <dd>{{ $nights }} {{ \Illuminate\Support\Str::plural('night', $nights) }}</dd>
                        </div>
                        <div>
                            <dt>Guests</dt>
                            <dd>{{ $guests }} {{ \Illuminate\Support\Str::plural('guest', $guests) }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <aside class="booking-summary-card" aria-labelledby="price-summary-title">
                <p class="eyebrow">A clear total, no surprises</p>
                <h2 id="price-summary-title">Price summary</h2>
                <p class="booking-rate">${{ number_format($room->price_per_night, 2) }} <span>per night</span></p>

                <div class="price-lines">
                    <div class="price-line"><span>Room · {{ $nights }} {{ \Illuminate\Support\Str::plural('night', $nights) }}</span><strong>${{ number_format($subtotal, 2) }}</strong></div>
                    <div class="price-line"><span>Taxes</span><strong>${{ number_format($tax, 2) }}</strong></div>
                    <div class="price-line total"><span>Total due at hotel</span><strong>${{ number_format($total, 2) }}</strong></div>
                </div>

                <form action="{{ route('bookings.store') }}" method="POST" class="booking-actions">
                    @csrf
                    <input type="hidden" name="room_id" value="{{ $room->id }}">
                    <input type="hidden" name="check_in" value="{{ $check_in }}">
                    <input type="hidden" name="check_out" value="{{ $check_out }}">
                    <input type="hidden" name="guests" value="{{ $guests }}">
                    @if ($customer)
                        <p class="booking-customer">Confirmation will be sent to <strong>{{ $customer->email }}</strong>.</p>
                    @else
                        <div class="booking-contact-fields">
                            <div class="field">
                                <label for="guest_name">Your name</label>
                                <input id="guest_name" name="guest_name" value="{{ old('guest_name') }}" autocomplete="name" required>
                            </div>
                            <div class="field">
                                <label for="guest_email">Email for confirmation</label>
                                <input id="guest_email" type="email" name="guest_email" value="{{ old('guest_email') }}" autocomplete="email" required>
                            </div>
                            <div class="field">
                                <label for="guest_phone">Phone <span>(optional)</span></label>
                                <input id="guest_phone" type="tel" name="guest_phone" value="{{ old('guest_phone') }}" autocomplete="tel">
                            </div>
                        </div>
                    @endif
                    <button class="button" type="submit">Confirm reservation <span aria-hidden="true">→</span></button>
                </form>
                <p class="booking-note">Payment is collected by the hotel. No online payment has been taken.</p>

                <a class="booking-change-room" href="{{ route('rooms.index', ['check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests]) }}">
                    <span>Looking for something different?</span>
                    <span class="booking-change-room-action">Browse other rooms <span aria-hidden="true">→</span></span>
                </a>
            </aside>
        </div>
    </div>
</main>
@endsection
