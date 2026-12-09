<div>
    <!-- Very little is needed to make a happy life. - Marcus Aurelius -->
</div>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #252820; font-size: 12px; }
        h1 { font-size: 25px; font-weight: 400; }
        table { width: 100%; border-collapse: collapse; margin-top: 28px; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid #ddd; }
        th { font-size: 10px; text-transform: uppercase; color: #777; }
        .right { text-align: right; }
        .muted { color: #777; }
    </style>
</head>
<body>
    <p style="letter-spacing: 3px">STAYEASE</p>
    <h1>Payment receipt {{ $payment->reference }}</h1>
    <p class="muted">{{ $hotel?->name }} · {{ $hotel?->address }}</p>
    <p>
        <strong>Guest:</strong> {{ $payment->reservation->guest_name ?? $payment->reservation->user?->name ?? 'Guest' }}<br>
        <strong>Reservation:</strong> {{ $payment->reservation->reference }}<br>
        <strong>Room:</strong> {{ $payment->reservation->room->name }}<br>
        <strong>Stay:</strong> {{ $payment->reservation->check_in->format('M j, Y') }} – {{ $payment->reservation->check_out->format('M j, Y') }}<br>
        <strong>Received:</strong> {{ $payment->paid_at?->format('M j, Y g:i A') }}<br>
        <strong>Method:</strong> {{ str_replace('_', ' ', $payment->method) }}
    </p>
    <table>
        <thead><tr><th>Description</th><th class="right">Amount</th></tr></thead>
        <tbody><tr><td>Payment received</td><td class="right">${{ number_format((float) $payment->amount, 2) }}</td></tr></tbody>
    </table>
    <p class="muted">This receipt confirms a payment recorded by the hotel. It does not indicate that an online payment gateway was used.</p>
</body>
</html>
