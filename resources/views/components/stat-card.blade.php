{{--
    Dashboard number: <x-stat-card label="Classes today" value="8" caption="5 confirmed" />
    Optional: icon="calendar" (see <x-icon>), href="..." (the whole card links to the list it counts) and
    tone="attention" (caption in the warning colour, for numbers that need action, such as proofs to check).
    The label and value stay next to each other in the markup (tests and screen readers read them as a pair).
--}}
@props(['label', 'value', 'caption' => null, 'icon' => null, 'href' => null, 'tone' => 'default'])

@php
    $tag = $href ? 'a' : 'div';
    $classes = [
        'relative block rounded-card border border-border bg-card p-4 sm:p-5',
        'transition-colors hover:border-primary/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary' => $href,
    ];
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class($classes) }} data-stat-card>
    @if ($icon)
        <span class="absolute top-4 right-4 inline-flex size-8 items-center justify-center rounded-control bg-primary-soft text-primary sm:top-5 sm:right-5">
            <x-icon :name="$icon" class="size-4.5" />
        </span>
    @endif
    <p @class(['text-sm text-muted', 'pr-10' => $icon])>{{ $label }}</p>
    <p class="mt-1 text-3xl font-bold text-ink max-sm:text-2xl">{{ $value }}</p>
    @if ($caption)
        <p @class(['mt-1.5 text-xs font-medium', 'text-accent-ink' => $tone !== 'attention', 'text-warning' => $tone === 'attention'])>{{ $caption }}@if ($href)<span aria-hidden="true"> →</span>@endif</p>
    @endif
</{{ $tag }}>
