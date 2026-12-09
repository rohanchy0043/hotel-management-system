@extends('layouts.site')
@section('title', 'Rooms & suites — StayEase')
@section('header_theme', 'site-header-on-light')
@section('header_style', 'position:absolute;color:var(--ink)')
@section('content')
<main class="page-shell rooms-page">
    <div class="container">
        <header class="rooms-intro">
            <div class="page-heading">
                <p class="eyebrow">StayEase Kathmandu</p>
                <h1>Find your room.</h1>
                <p>Considered spaces, made for slow mornings and good nights.</p>
            </div>
            <p class="room-count"><strong>{{ $rooms->total() }}</strong><span>{{ Str::plural('room', $rooms->total()) }} to discover</span></p>
        </header>

        <form class="room-discovery-form" action="{{ route('rooms.index') }}" method="GET">
            <section class="room-searchbar" aria-labelledby="room-search-title">
                <div class="room-search-copy">
                    <p class="eyebrow">Plan your stay</p>
                    <h2 id="room-search-title">When would you like to visit?</h2>
                </div>
                <div class="room-search-fields">
                    <div class="field"><label for="filter-in">Check in</label><input id="filter-in" type="date" name="check_in" value="{{ request('check_in') }}" min="{{ today()->toDateString() }}" data-check-in="#filter-out"></div>
                    <div class="field"><label for="filter-out">Check out</label><input id="filter-out" type="date" name="check_out" value="{{ request('check_out') }}" min="{{ today()->addDay()->toDateString() }}"></div>
                    <div class="field"><label for="filter-guests">Guests</label><input id="filter-guests" type="number" min="1" max="{{ $maxGuestCount }}" name="guests" value="{{ min((int) request('guests', 2), $maxGuestCount) }}"></div>
                </div>
                <button class="button" type="submit">Find availability <span aria-hidden="true">→</span></button>
            </section>

            <div class="filter-layout">
                <aside class="filters" aria-labelledby="room-filters-title">
                    <div class="filters-heading">
                        <p class="eyebrow">Make it yours</p>
                        <h2 id="room-filters-title">Room filters</h2>
                    </div>
                    <div class="field"><label for="filter-type">Room type</label><select id="filter-type" name="type"><option value="">All room types</option>@foreach ($types as $type)<option value="{{ $type->slug }}" @selected(request('type') === $type->slug)>{{ $type->name }}</option>@endforeach</select></div>
                    <div class="field"><label for="min-price">Minimum / night</label><input id="min-price" type="number" name="min_price" min="0" value="{{ request('min_price') }}"></div>
                    <div class="field"><label for="max-price">Maximum / night</label><input id="max-price" type="number" name="max_price" min="0" value="{{ request('max_price') }}"></div>
                    <div class="field"><label for="sort">Sort by</label><select id="sort" name="sort"><option value="price_asc" @selected(request('sort', 'price_asc') === 'price_asc')>Price: low to high</option><option value="price_desc" @selected(request('sort') === 'price_desc')>Price: high to low</option></select></div>
                    @if ($amenities->isNotEmpty())
                        <fieldset class="field amenity-filter">
                            <legend>Amenities</legend>
                            @foreach ($amenities as $amenity)
                                <label><input type="checkbox" name="amenities[]" value="{{ $amenity->slug }}" @checked(in_array($amenity->slug, request('amenities', [])))>{{ $amenity->name }}</label>
                            @endforeach
                        </fieldset>
                    @endif
                    <button class="button" type="submit">Apply filters</button>
                </aside>

                <section class="rooms-results" aria-label="Room results">
                    <div class="rooms-results-heading">
                        <p>Available rooms</p>
                        @if (request()->filled('check_in') && request()->filled('check_out'))
                            <span>{{ \Illuminate\Support\Carbon::parse(request('check_in'))->format('M j') }} — {{ \Illuminate\Support\Carbon::parse(request('check_out'))->format('M j, Y') }}</span>
                        @endif
                    </div>
                    @if ($rooms->isNotEmpty())
                        <div class="room-grid-list">@foreach ($rooms as $room)@include('rooms.partials.card', ['room' => $room])@endforeach</div>
                        {{ $rooms->links('pagination::simple-tailwind') }}
                    @else
                        <div class="room-empty"><h2>No rooms match your search.</h2><p>Try changing your dates or filters, or contact us and we’ll be glad to help.</p><a class="text-link" href="{{ route('rooms.index') }}">Clear all filters →</a></div>
                    @endif
                </section>
            </div>
        </form>
    </div>
</main>
@endsection
