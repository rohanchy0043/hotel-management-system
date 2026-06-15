<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'StayEase — A slower kind of city stay')</title>
    <meta name="description" content="@yield('description', 'A considered boutique hotel in the heart of Kathmandu. Find a room, settle in and stay a little longer.')">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="site-header @yield('header_theme')" style="@yield('header_style')">
    <div class="nav-wrap">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>STAYEASE</span></a>
        <button class="menu-toggle" data-menu-toggle aria-label="Toggle navigation" aria-expanded="false">≡</button>
        <nav class="nav-links" data-menu aria-label="Main navigation">
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('rooms.index') }}">Rooms</a>
            <a href="{{ route('home') }}#about">About</a>
            <a href="{{ route('home') }}#amenities">Amenities</a>
            <a href="{{ route('home') }}#contact">Contact</a>
            <a href="{{ route('bookings.lookup') }}">Find a booking</a>
            @auth
                <a href="{{ route('account.show') }}">My account</a>
            @else
                <a href="{{ route('login') }}">Login</a>
            @endauth
            <a class="button button-light" href="{{ route('rooms.index') }}">Book your stay</a>
        </nav>
    </div>
</header>

@if (session('status') || session('contact_sent'))
    <div class="container" style="position:relative;z-index:5;padding-top:20px">
        <div class="alert">{{ session('status') ?? session('contact_sent') }}</div>
    </div>
@endif
@if ($errors->any())
    <div class="container" style="position:relative;z-index:5;padding-top:20px">
        <div class="alert alert-error">{{ $errors->first() }}</div>
    </div>
@endif
@yield('content')

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div><a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>STAYEASE</span></a><p>A small city retreat for considered stays and unhurried mornings.</p></div>
            <div><h4>Explore</h4><div class="footer-links"><a href="{{ route('rooms.index') }}">Rooms & suites</a><a href="{{ route('home') }}#about">Our story</a><a href="{{ route('home') }}#amenities">Amenities</a></div></div>
            <div><h4>Visit</h4><div class="footer-links"><span>{{ $hotel?->address ?? 'Kathmandu, Nepal' }}</span><a href="mailto:{{ $hotel?->email ?? 'hello@stayease.example' }}">{{ $hotel?->email ?? 'hello@stayease.example' }}</a><a href="tel:{{ $hotel?->phone ?? '+97715550142' }}">{{ $hotel?->phone ?? '+977 1 555 0142' }}</a></div></div>
            <div><h4>Information</h4><div class="footer-links"><a href="{{ route('privacy') }}">Privacy</a><a href="{{ route('terms') }}">Terms</a><a href="{{ route('home') }}#contact">Get in touch</a></div></div>
        </div>
        <div class="footer-bottom"><span>© {{ now()->year }} StayEase. A little room to breathe.</span><span>Made for unhurried stays.</span></div>
    </div>
</footer>
</body>
</html>
