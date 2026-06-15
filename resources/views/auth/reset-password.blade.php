<x-guest-layout>
    <x-auth-heading
        eyebrow="Account recovery"
        title="Choose a new password."
        description="Create a new password for your StayEase account."
    />

    <form method="POST" action="{{ route('password.store') }}" class="auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="auth-field">
            <x-input-label for="email" value="Email address" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="email" :aria-invalid="$errors->has('email')" aria-describedby="{{ $errors->has('email') ? 'reset-email-error' : '' }}" />
            <x-input-error id="reset-email-error" :messages="$errors->get('email')" class="auth-field-error" role="alert" />
        </div>

        <div class="auth-field">
            <x-input-label for="password" value="New password" />
            <x-auth-password-input
                id="password"
                name="password"
                autocomplete="new-password"
                :invalid="$errors->has('password')"
                :describedby="$errors->has('password') ? 'reset-password-error' : null"
            />
            <x-input-error id="reset-password-error" :messages="$errors->get('password')" class="auth-field-error" role="alert" />
        </div>

        <div class="auth-field">
            <x-input-label for="password_confirmation" value="Confirm new password" />
            <x-auth-password-input
                id="password_confirmation"
                name="password_confirmation"
                autocomplete="new-password"
                :invalid="$errors->has('password_confirmation')"
                :describedby="$errors->has('password_confirmation') ? 'reset-confirmation-error' : null"
            />
            <x-input-error id="reset-confirmation-error" :messages="$errors->get('password_confirmation')" class="auth-field-error" role="alert" />
        </div>

        <x-primary-button class="auth-submit">Save new password <span aria-hidden="true">→</span></x-primary-button>
    </form>
</x-guest-layout>
