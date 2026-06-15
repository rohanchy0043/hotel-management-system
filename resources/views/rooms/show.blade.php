@extends('layouts.site')
@section('title', $room->name.' — StayEase')
@section('header_theme', 'site-header-on-light')
@section('header_style', 'position:absolute;color:var(--ink)')
@section('content')
<main class="page-shell">
    <div class="container">
        <div class="page-heading"><p class="eyebrow">{{ $room->type->name }} · Room {{ $room->number }}</p><h1>{{ $room->name }}</h1></div>
        <div class="intro-grid">
            <div class="intro-image" style="min-height:500px"><img style="width:100%" src="{{ $room->cover_image_url ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=1200&q=80' }}" alt="{{ $room->name }}"></div>
            <div class="editorial-copy"><h2>A restful place to return to.</h2><p>{{ $room->description }}</p><p>{{ $room->capacity }} guests · {{ $room->bed_type }} bed</p><p class="room-amenities">{{ $room->amenities->pluck('name')->join(' · ') }}</p><h3 style="font-weight:400">${{ number_format($room->price_per_night, 2) }} <small style="font:12px var(--sans);color:var(--muted)">per night</small></h3>
                <form action="{{ route('bookings.create') }}" method="GET">
                    <input type="hidden" name="room" value="{{ $room->id }}">
                    <div class="field"><label for="arrival">Check in</label><input id="arrival" type="date" name="check_in" min="{{ today()->toDateString() }}" required data-check-in="#departure"></div>
                    <div class="field" style="margin-top:15px"><label for="departure">Check out</label><input id="departure" type="date" name="check_out" min="{{ today()->addDay()->toDateString() }}" required></div>
                    <div class="field" style="margin-top:15px"><label for="guests">Guests</label><select id="guests" name="guests">@for ($i = 1; $i <= $room->capacity; $i++)<option value="{{ $i }}">{{ $i }} {{ Str::plural('guest', $i) }}</option>@endfor</select></div>
                    <button class="button" style="margin-top:24px" type="submit">Check availability</button>
                </form>
            </div>
        </div>
        @if ($room->images->isNotEmpty())
            <div class="detail-gallery {{ $room->images->count() === 1 ? 'single' : '' }}" aria-label="Room photo gallery">
                @foreach ($room->images as $image)
                    <img src="{{ $image->url }}" alt="{{ $image->alt_text ?: $room->name }}" loading="lazy">
                @endforeach
            </div>
        @endif
    </div>
</main>
@endsection
