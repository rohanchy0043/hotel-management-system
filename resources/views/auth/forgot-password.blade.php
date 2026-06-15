<x-guest-layout>
    <x-auth-heading
        eyebrow="Account recovery"
        title="Let's get you back in."
        description="Enter the email address on your account and we'll send you a secure password reset link."
    />

    <x-auth-session-status class="auth-status" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf
        @if (request()->query('redirect'))
            <input type="hidden" name="redirect" value="{{ request()->query('redirect') }}">
        @endif

        <div class="auth-field">
            <x-input-label for="email" value="Email address" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="email" :aria-invalid="$errors->has('email')" aria-describedby="{{ $errors->has('email') ? 'forgot-email-error' : '' }}" />
            <x-input-error id="forgot-email-error" :messages="$errors->get('email')" class="auth-field-error" role="alert" />
        </div>

        <x-primary-button class="auth-submit">Email reset link <span aria-hidden="true">→</span></x-primary-button>
    </form>
</x-guest-layout>
