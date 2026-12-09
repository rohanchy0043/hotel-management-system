@extends('layouts.site')

@section('title', 'StayEase — A slower kind of city stay')
@section('content')
<main>
    <section class="hero" style="background-image:url('{{ $hotel?->hero_image ?? 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=2200&q=85' }}')">
        <div class="hero-content reveal">
            <p class="eyebrow">Kathmandu · Nepal</p>
            <h1>A little room<br>to breathe.</h1>
            <p class="hero-copy">A considered city retreat, where warm hospitality and the rhythm of Kathmandu meet.</p>
        </div>
        <form class="booking-bar" method="GET" action="{{ route('rooms.index') }}">
            <div class="booking-fields">
                <div class="field"><label for="arrival">Check in</label><input id="arrival" name="check_in" type="date" min="{{ today()->toDateString() }}" value="{{ request('check_in') }}" data-check-in="#departure" required></div>
                <div class="field"><label for="departure">Check out</label><input id="departure" name="check_out" type="date" min="{{ today()->addDay()->toDateString() }}" value="{{ request('check_out') }}" required></div>
                <div class="field"><label for="guests">Guests</label><select id="guests" name="guests">@for($guestCount = 1; $guestCount <= $maxGuestCount; $guestCount++)<option value="{{ $guestCount }}" @selected((int) request('guests', 2) === $guestCount)>{{ $guestCount }} {{ Str::plural('guest', $guestCount) }}</option>@endfor</select></div>
                <button class="button" type="submit">Find a room <span aria-hidden="true">→</span></button>
            </div>
        </form>
    </section>

    <section class="section" id="about">
        <div class="container intro-grid">
            <div class="intro-image reveal">
                <img src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1300&q=85" alt="Natural textures and soft afternoon light in a welcoming hotel interior" loading="lazy">
                <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=700&q=82" alt="A quiet corner with handcrafted furniture" loading="lazy">
            </div>
            <div class="editorial-copy reveal">
                <p class="eyebrow">A thoughtful place to land</p>
                <h2>Rooted here.<br>Restful everywhere.</h2>
                <p>{{ $hotel?->description ?? 'A considered city retreat, shaped by quiet comfort and the character of Kathmandu.' }} Every detail is an invitation to slow down, look around and feel at home.</p>
                <a class="text-link" href="{{ route('rooms.index') }}">Discover our rooms <span>→</span></a>
            </div>
        </div>
    </section>

    <section class="section" style="padding-top:45px">
        <div class="container">
            <div class="featured-heading">
                <div class="section-heading reveal"><p class="eyebrow">Stay a while</p><h2>Rooms with a sense of place.</h2><p>Natural materials, considered comforts and enough space to make yourself at home.</p></div>
                <a class="button featured-rooms-link" href="{{ route('rooms.index') }}">View all rooms <span aria-hidden="true">→</span></a>
            </div>
            <div class="room-grid">
                @forelse ($rooms as $room)
                    @include('rooms.partials.card', ['room' => $room])
                @empty
                    <p>Room details are being prepared. Please check back soon.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="feature-band">
        <div class="container"><div class="feature-copy reveal"><p class="eyebrow" style="color:#e2dfd3">A city that stays with you</p><h2>Find your own pace in Kathmandu.</h2><p>Step outside to discover lively streets, centuries of craft and the quiet corners only locals know.</p><a class="button button-outline" href="#contact">Plan your visit</a></div></div>
    </section>

    <section class="section section-dark" id="amenities">
        <div class="container">
            <div class="section-heading reveal"><p class="eyebrow" style="color:#aab09f">The small comforts</p><h2>Everything in its right place.</h2><p>Thoughtful essentials and warm, attentive service make room for a stay that feels entirely your own.</p></div>
            <div class="amenity-grid">
                @forelse ($hotel?->amenities ?? [] as $amenity)
                    <div class="amenity-item"><span>{{ $amenity->name }}</span><span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span></div>
                @empty
                    <p>Our current amenities are being updated. Please contact us for details.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-heading reveal"><p class="eyebrow">A few familiar details</p><h2>Spaces to settle into.</h2></div>
            <div class="gallery-grid reveal">
                <img src="https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1000&q=82" alt="Sunlit hotel lounge" loading="lazy">
                <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=900&q=82" alt="Restaurant table set for dinner" loading="lazy">
                <img src="https://images.unsplash.com/photo-1571896349842-33c89424de2d?auto=format&fit=crop&w=900&q=82" alt="Calm outdoor pool" loading="lazy">
                <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1300&q=82" alt="Quiet contemporary suite interior" loading="lazy">
            </div>
        </div>
    </section>

    @if ($reviews->isNotEmpty())
    <section class="section" style="padding-top:10px">
        <div class="container">
            <div class="section-heading reveal"><p class="eyebrow">Notes from our guests</p><h2>Kind words, honestly earned.</h2></div>
            <div class="review-grid">
                @foreach ($reviews as $review)
                    <article class="review"><div class="review-stars" aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}</div><blockquote>“{{ $review->body }}”</blockquote><cite>{{ $review->user->name }} · verified stay</cite></article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <section class="section" id="contact">
        <div class="container contact-grid">
            <div class="reveal"><p class="eyebrow">We’re here to help</p><h2 class="section-heading" style="margin-bottom:20px"><span style="font-family:var(--serif);font-size:clamp(36px,5vw,62px);font-weight:400">A question before you arrive?</span></h2><div class="contact-details"><p>{{ $hotel?->address ?? 'Thamel, Kathmandu, Nepal' }}</p><p><a href="tel:{{ $hotel?->phone ?? '+97715550142' }}">{{ $hotel?->phone ?? '+977 1 555 0142' }}</a></p><p><a href="mailto:{{ $hotel?->email ?? 'hello@stayease.example' }}">{{ $hotel?->email ?? 'hello@stayease.example' }}</a></p><p><a class="text-link" target="_blank" rel="noopener noreferrer" href="https://maps.google.com/?q={{ urlencode(implode(', ', array_unique(array_filter([$hotel?->address ?? 'Thamel', $hotel?->city ?? 'Kathmandu', $hotel?->country ?? 'Nepal'])))) }}">Find us on the map →</a></p></div></div>
            <form class="contact-form reveal" action="{{ route('contact.store') }}" method="POST">
                @csrf
                <div class="field"><label for="contact-name">Your name</label><input id="contact-name" name="name" value="{{ old('name') }}" required></div>
                <div class="field"><label for="contact-email">Email address</label><input id="contact-email" name="email" type="email" value="{{ old('email') }}" required></div>
                <div class="field wide"><label for="contact-message">How can we help?</label><textarea id="contact-message" name="message" required>{{ old('message') }}</textarea></div>
                <div class="wide"><button class="button" type="submit">Send an enquiry</button></div>
            </form>
        </div>
    </section>
</main>
@endsection
