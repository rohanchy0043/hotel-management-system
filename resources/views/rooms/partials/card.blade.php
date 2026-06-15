<article class="room-card reveal">
    <a class="room-photo" href="{{ route('rooms.show', $room->number) }}"><img src="{{ $room->cover_image_url ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=1200&q=80' }}" alt="{{ $room->name }}" loading="lazy"></a>
    <div class="room-meta"><h3><a href="{{ route('rooms.show', $room->number) }}">{{ $room->name }}</a></h3><span class="room-price">${{ number_format($room->price_per_night, 0) }} <span style="color:var(--muted)">/ night</span></span></div>
    <div class="room-details"><span>{{ $room->type->name }} · {{ $room->capacity }} guests · {{ $room->bed_type }} bed</span><a class="text-link" href="{{ route('rooms.show', $room->number) }}">Details →</a></div>
    <p class="room-amenities">{{ $room->amenities->pluck('name')->join(' · ') }}</p>
    @if (request()->filled('check_in') && request()->filled('check_out'))
        <a class="button room-book-cta" href="{{ route('bookings.create', ['room' => $room->id, 'check_in' => request('check_in'), 'check_out' => request('check_out'), 'guests' => request('guests', 1)]) }}">Reserve these dates <span aria-hidden="true">→</span></a>
    @else
        <a class="button button-outline room-book-cta" href="{{ route('rooms.show', $room->number) }}">Choose room dates <span aria-hidden="true">→</span></a>
    @endif
</article>
