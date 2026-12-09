<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Guest reviews — StayEase</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-side">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>STAYEASE</span></a>
        <p class="admin-label">Administration</p>
        <nav class="admin-nav">
            <a href="{{ route('admin.dashboard') }}">Overview</a>
            <a href="{{ route('admin.reservations.index') }}">Reservations</a>
            <a href="{{ route('admin.guests.index') }}">Guests</a>
            <a href="{{ route('admin.rooms.index') }}">Rooms</a>
            <a href="{{ route('admin.reviews.index') }}" class="active">Guest reviews</a>
            <a href="{{ route('home') }}">View website</a>
        </nav>
    </aside>
    <main class="admin-main">
        <div class="admin-top"><div><p class="eyebrow" style="margin-bottom:4px">Completed guest stays</p><h1>Guest reviews</h1></div></div>
        @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
        <section class="admin-panel">
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Guest</th><th>Stay</th><th>Rating</th><th>Review</th><th>Visibility</th><th>Action</th></tr></thead>
                    <tbody>
                    @forelse($reviews as $review)
                        <tr>
                            <td>{{ $review->user->name }}</td>
                            <td>{{ $review->reservation->reference }} · {{ $review->reservation->room->name }}</td>
                            <td>{{ $review->rating }} / 5</td>
                            <td>{{ $review->body }}</td>
                            <td>{{ $review->is_published ? 'Published' : 'Pending review' }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.reviews.update', $review) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_published" value="{{ $review->is_published ? 0 : 1 }}">
                                    <button class="text-link" type="submit">{{ $review->is_published ? 'Hide' : 'Publish' }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No guest reviews have been submitted.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $reviews->links('pagination::simple-tailwind') }}
        </section>
    </main>
</div>
</body>
</html>
