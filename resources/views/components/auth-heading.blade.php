@props(['eyebrow', 'title', 'description' => null])

<header class="auth-heading">
    <p class="eyebrow">{{ $eyebrow }}</p>
    <h1>{{ $title }}</h1>
    @if ($description)
        <p>{{ $description }}</p>
    @endif
</header>
