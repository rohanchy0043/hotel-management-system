<x-guest-layout>
    <x-auth-heading
        eyebrow="Your StayEase account"
        title="Welcome back."
        description="Sign in to see your upcoming stays, booking history and invoices."
    />

    <x-auth-session-status class="auth-status" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="auth-form">
        @csrf
        @if (request()->query('redirect'))
            <input type="hidden" name="redirect" value="{{ request()->query('redirect') }}">
        @endif

        <div class="auth-field">
            <x-input-label for="email" value="Email address" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" :aria-invalid="$errors->has('email')" aria-describedby="{{ $errors->has('email') ? 'login-email-error' : '' }}" />
            <x-input-error id="login-email-error" :messages="$errors->get('email')" class="auth-field-error" role="alert" />
        </div>

        <div class="auth-field">
            <div class="auth-field-heading">
                <x-input-label for="password" value="Password" />
                @if (Route::has('password.request'))
                    <a class="auth-inline-link" href="{{ route('password.request', request()->only('redirect')) }}">Forgot password?</a>
                @endif
            </div>
            <x-auth-password-input
                id="password"
                name="password"
                autocomplete="current-password"
                :invalid="$errors->has('password')"
                :describedby="$errors->has('password') ? 'login-password-error' : null"
            />
            <x-input-error id="login-password-error" :messages="$errors->get('password')" class="auth-field-error" role="alert" />
        </div>

        <div class="auth-form-options">
            <label class="auth-remember" for="remember_me">
                <input id="remember_me" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Remember me</span>
            </label>
        </div>

        <x-primary-button class="auth-submit auth-submit-compact">
            {{ __('Sign in') }} <span aria-hidden="true">→</span>
        </x-primary-button>
    </form>

    @if (Route::has('register'))
        <div class="auth-switch">
            <div>
                <p class="eyebrow">New here?</p>
                <p>An account keeps your stays and invoices together.</p>
            </div>
            <a class="button button-outline" href="{{ route('register', request()->only('redirect')) }}">Create an account</a>
        </div>
    @endif
</x-guest-layout>
