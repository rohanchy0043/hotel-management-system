<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create reservation — StayEase</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="admin-body"><div class="admin-shell"><aside class="admin-side"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>STAYEASE</span></a><p class="admin-label">Front desk</p><nav class="admin-nav"><a href="{{ route('admin.dashboard') }}">Overview</a><a class="active" href="{{ route('admin.reservations.index') }}">Reservations</a><a href="{{ route('admin.guests.index') }}">Guests</a></nav></aside>
<main class="admin-main"><div class="admin-top"><div><p class="eyebrow" style="margin-bottom:4px">Front desk</p><h1>Create reservation</h1></div><a class="text-link" href="{{ route('admin.reservations.index') }}">← Reservations</a></div>
    @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
    <form class="admin-panel admin-form" method="POST" action="{{ route('admin.reservations.store') }}">@csrf
        <div class="field"><label for="user_id">Guest account</label><select id="user_id" name="user_id" required><option value="">Select a guest</option>@foreach($guests as $guest)<option value="{{ $guest->id }}" @selected(old('user_id')==$guest->id)>{{ $guest->name }} · {{ $guest->email }}</option>@endforeach</select></div>
        <div class="field"><label for="room_id">Room</label><select id="room_id" name="room_id" required>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id')==$room->id)>{{ $room->number }} · {{ $room->name }} · ${{ number_format($room->price_per_night,2) }}/night · max {{ $room->capacity }}</option>@endforeach</select></div>
        <div class="field"><label for="check_in">Check-in</label><input id="check_in" type="date" name="check_in" min="{{ today()->toDateString() }}" value="{{ old('check_in') }}" required data-check-in="#check_out"></div>
        <div class="field"><label for="check_out">Check-out</label><input id="check_out" type="date" name="check_out" min="{{ today()->addDay()->toDateString() }}" value="{{ old('check_out') }}" required></div>
        <div class="field"><label for="guests">Number of guests</label><input id="guests" type="number" name="guests" min="1" max="20" value="{{ old('guests',1) }}" required></div>
        <div class="wide"><p style="color:var(--muted);font-size:12px">Availability and capacity are checked again under a database transaction when this reservation is saved. The guest will receive the configured confirmation email.</p><button class="button" type="submit">Create pending reservation</button></div>
    </form>
</main></div></body></html>
