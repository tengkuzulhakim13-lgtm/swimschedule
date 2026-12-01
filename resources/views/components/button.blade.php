{{--
    Button: <x-button>Save</x-button>, <x-button variant="secondary" href="/x">Open</x-button>
    Variants: primary (default), secondary, danger (solid, for the final confirm), danger-secondary (outlined, for
    Reject or Delete next to a primary action). size="sm" for compact rows and headers.
    busy-label="Saving…" swaps the label and disables the button while the form is sent (resources/js/submit-feedback.js).
    With href it renders a link.
--}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'submit', 'size' => 'md', 'busyLabel' => null])

@php
    $variants = [
        'primary' => 'border border-primary bg-primary text-white hover:bg-primary/90',
        'secondary' => 'border border-primary/35 bg-card text-primary hover:border-primary hover:bg-primary-soft',
        'danger' => 'border border-danger bg-danger text-white hover:bg-danger/90',
        'danger-secondary' => 'border border-danger/45 bg-card text-danger hover:border-danger hover:bg-danger-soft',
    ];

    $sizes = [
        'md' => 'px-5 py-2.5',
        'sm' => 'px-3.5 py-1.5',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 rounded-control text-sm font-semibold '
        .'transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary '
        .'disabled:cursor-not-allowed disabled:border-border disabled:bg-border disabled:text-muted '
        .($sizes[$size] ?? throw new InvalidArgumentException("Unknown button size [{$size}].")).' '
        .($variants[$variant] ?? throw new InvalidArgumentException("Unknown button variant [{$variant}]."));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @if ($busyLabel) data-busy-label="{{ $busyLabel }}" @endif {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
