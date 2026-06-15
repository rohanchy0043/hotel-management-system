<h1>Thank you for choosing StayEase</h1>
<p>Hello {{ $reservation->guest_name ?? $reservation->user?->name }}, your reservation request is in our system. The hotel will confirm it shortly.</p>
<p><strong>Reference:</strong> {{ $reservation->reference }}</p>
<p><strong>Room:</strong> {{ $reservation->room->name }}</p>
<p><strong>Stay:</strong> {{ $reservation->check_in->format('M j, Y') }} – {{ $reservation->check_out->format('M j, Y') }}</p>
<p><strong>Total due at the hotel:</strong> ${{ number_format($reservation->total, 2) }}</p>
<p>To securely look up your reservation, visit <a href="{{ route('bookings.lookup') }}">StayEase booking lookup</a>, enter your reference and this email address, then follow the verification link we send you.</p>
<p>No online payment has been taken.</p>
