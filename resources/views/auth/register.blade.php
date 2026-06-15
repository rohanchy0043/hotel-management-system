<x-guest-layout>
    <x-auth-heading
        eyebrow="A place for your stays"
        title="Create your account."
        description="Keep reservations, invoices and upcoming plans together. Creating an account is optional."
    />

    <form method="POST" action="{{ route('register') }}" class="auth-form">
        @csrf
        @if (request()->query('redirect'))
            <input type="hidden" name="redirect" value="{{ request()->query('redirect') }}">
        @endif

        <div class="auth-field">
            <x-input-label for="name" value="Full name" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" :aria-invalid="$errors->has('name')" aria-describedby="{{ $errors->has('name') ? 'register-name-error' : '' }}" />
            <x-input-error id="register-name-error" :messages="$errors->get('name')" class="auth-field-error" role="alert" />
        </div>

        <div class="auth-field">
            <x-input-label for="email" value="Email address" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="email" :aria-invalid="$errors->has('email')" aria-describedby="{{ $errors->has('email') ? 'register-email-error' : '' }}" />
            <x-input-error id="register-email-error" :messages="$errors->get('email')" class="auth-field-error" role="alert" />
        </div>

        <div class="auth-field">
            <x-input-label for="password" value="Password" />
            <x-auth-password-input
                id="password"
                name="password"
                autocomplete="new-password"
                :invalid="$errors->has('password')"
                :describedby="$errors->has('password') ? 'password-hint register-password-error' : 'password-hint'"
            />
            <p id="password-hint" class="auth-field-hint">Choose a strong password you don't use elsewhere.</p>
            <x-input-error id="register-password-error" :messages="$errors->get('password')" class="auth-field-error" role="alert" />
        </div>

        <div class="auth-field">
            <x-input-label for="password_confirmation" value="Confirm password" />
            <x-auth-password-input
                id="password_confirmation"
                name="password_confirmation"
                autocomplete="new-password"
                :invalid="$errors->has('password_confirmation')"
                :describedby="$errors->has('password_confirmation') ? 'register-password-confirmation-error' : null"
            />
            <x-input-error id="register-password-confirmation-error" :messages="$errors->get('password_confirmation')" class="auth-field-error" role="alert" />
        </div>

        <x-primary-button class="auth-submit">
            {{ __('Create guest account') }} <span aria-hidden="true">→</span>
        </x-primary-button>
    </form>
    <div class="auth-switch">
        <div>
            <p class="eyebrow">Already have an account?</p>
            <p>Sign in to continue to your stays.</p>
        </div>
        <a class="button button-outline" href="{{ route('login', request()->only('redirect')) }}">Sign in</a>
    </div>
</x-guest-layout>
