{{--
    Filter chip: <x-chip href="?role=instructor" :active="$role === 'instructor'">Instructor</x-chip>
    Without href it is a toggle button (for Alpine-driven filters).
--}}
@props(['active' => false, 'href' => null])

@php
    $classes = [
        'inline-flex items-center gap-1.5 rounded-control border px-3 py-1.5 text-sm whitespace-nowrap transition-colors',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
        'border-primary bg-primary-soft font-medium text-primary' => $active,
        'border-border bg-card text-ink hover:bg-page' => ! $active,
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($active) aria-current="true" @endif {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="button" aria-pressed="{{ $active ? 'true' : 'false' }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
