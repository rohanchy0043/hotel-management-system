<x-guest-layout>
    <x-auth-heading
        eyebrow="One last step"
        title="Verify your email."
        description="Open the verification link we sent you to protect your account and keep your bookings connected."
    />

    @if (session('status') == 'verification-link-sent')
        <div class="auth-status auth-status-success" role="status">
            A fresh verification link has been sent to your email address.
        </div>
    @endif

    <div class="auth-form">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="auth-submit">Resend verification email <span aria-hidden="true">→</span></x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="auth-text-button">Sign out</button>
        </form>
    </div>
</x-guest-layout>
