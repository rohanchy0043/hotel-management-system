@props([
    'id',
    'name',
    'autocomplete',
    'invalid' => false,
    'describedby' => null,
    'autofocus' => false,
])

<div class="auth-password-control">
    <input
        id="{{ $id }}"
        class="auth-password-input"
        type="password"
        name="{{ $name }}"
        autocomplete="{{ $autocomplete }}"
        required
        aria-invalid="{{ $invalid ? 'true' : 'false' }}"
        @if ($describedby) aria-describedby="{{ $describedby }}" @endif
        @if ($autofocus) autofocus @endif
    >
    <button
        class="auth-password-toggle"
        type="button"
        data-password-toggle
        aria-controls="{{ $id }}"
        aria-label="Show password"
        aria-pressed="false"
    >
        <svg data-password-show-icon aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"></path>
            <circle cx="12" cy="12" r="2.5"></circle>
        </svg>
        <svg data-password-hide-icon aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" hidden>
            <path d="M3 3l18 18"></path>
            <path d="M10.6 6.2A10.7 10.7 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15.4 15.4 0 0 1-3.1 3.8M6.2 6.2C3.9 7.7 2.5 12 2.5 12s3.4 6 9.5 6c1 0 2-.2 2.9-.5"></path>
            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
        </svg>
    </button>
</div>
