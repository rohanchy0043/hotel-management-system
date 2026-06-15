<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'StayEase') }} · Guest account</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="auth-shell">
    <section class="auth-image" aria-label="StayEase guest room">
        <a class="brand auth-brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>STAYEASE</span></a>
        <div class="auth-visual-copy">
            <p class="auth-visual-eyebrow">A considered city retreat</p>
            <h2>Make room<br>for a slower stay.</h2>
            <p>Thoughtful rooms, warm Kathmandu mornings, and a little space to settle in.</p>
        </div>
        <div class="auth-visual-meta"><span>THAMEL · KATHMANDU</span><span>STAYEASE</span></div>
    </section>
    <section class="auth-pane">
        <div class="auth-card">
            <div class="auth-topline">
                <a class="brand auth-mobile-brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>STAYEASE</span></a>
                <a class="text-link auth-back" href="{{ route('home') }}"><span aria-hidden="true">←</span> Back to StayEase</a>
            </div>
            {{ $slot }}
        </div>
    </section>
</main>
</body>
</html>
