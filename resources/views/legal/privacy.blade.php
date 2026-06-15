@extends('layouts.site')
@section('title', 'Privacy — StayEase')
@section('header_style', 'position:absolute;color:var(--ink)')
@section('content')
<main class="page-shell"><article class="container" style="max-width:760px"><p class="eyebrow">StayEase · Guest information</p><h1 style="font:400 48px var(--serif)">Privacy notice</h1><p>We use the details you provide to manage your account, respond to enquiries and administer reservations. Reservation records are visible to authorized hotel staff for operational purposes.</p><h2 style="font:400 27px var(--serif);margin-top:32px">Your account</h2><p>You can update your profile and review your booking history from My account. Passwords are stored as secure hashes. Email and password reset messages are sent using the mail service configured by the hotel operator.</p><h2 style="font:400 27px var(--serif);margin-top:32px">Contact</h2><p>For privacy questions or requests, please <a class="text-link" href="{{ route('home') }}#contact">contact the hotel</a>. The hotel operator should configure this notice to reflect its local legal obligations before accepting guest reservations.</p></article></main>
@endsection
