@props(['title', 'description' => null])

<section {{ $attributes->class('rounded-card border border-border bg-card p-6') }}>
    <h2 class="text-xl font-semibold">{{ $title }}</h2>
    @if ($description)
        <p class="mt-1 text-sm text-muted">{{ $description }}</p>
    @endif

    <div class="mt-5">
        {{ $slot }}
    </div>
</section>
