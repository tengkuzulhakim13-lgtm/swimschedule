{{--
    Button: <x-button>Save</x-button>, <x-button variant="secondary" href="/x">Open</x-button>
    Variants: primary (default), secondary, danger. With href it renders a link.
--}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'submit'])

@php
    $variants = [
        'primary' => 'bg-primary text-white hover:bg-primary/90',
        'secondary' => 'border border-border bg-card text-primary hover:bg-page',
        'danger' => 'bg-danger text-white hover:bg-danger/90',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 rounded-control px-5 py-2.5 text-sm font-semibold '
        .'transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary '
        .'disabled:cursor-not-allowed disabled:opacity-50 '
        .($variants[$variant] ?? throw new InvalidArgumentException("Unknown button variant [{$variant}]."));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
