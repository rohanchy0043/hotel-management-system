<x-guest-layout>
    <x-auth-heading
        eyebrow="Security check"
        title="Confirm it's you."
        description="For your security, enter your password again before continuing."
    />

    <form method="POST" action="{{ route('password.confirm') }}" class="auth-form">
        @csrf

        <div class="auth-field">
            <x-input-label for="password" value="Password" />
            <x-auth-password-input
                id="password"
                name="password"
                autocomplete="current-password"
                :invalid="$errors->has('password')"
                :describedby="$errors->has('password') ? 'confirm-password-error' : null"
                :autofocus="true"
            />
            <x-input-error id="confirm-password-error" :messages="$errors->get('password')" class="auth-field-error" role="alert" />
        </div>

        <x-primary-button class="auth-submit">Confirm password <span aria-hidden="true">→</span></x-primary-button>
    </form>
</x-guest-layout>
