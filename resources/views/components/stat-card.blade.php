{{-- Dashboard number: <x-stat-card label="Classes today" value="8" caption="5 confirmed" /> --}}
@props(['label', 'value', 'caption' => null])

<div {{ $attributes->class('rounded-card border border-border bg-card px-5 py-5') }}>
    <p class="text-sm text-muted">{{ $label }}</p>
    <p class="mt-1 text-3xl font-bold text-ink">{{ $value }}</p>
    @if ($caption)
        <p class="mt-1.5 text-xs text-accent-ink">{{ $caption }}</p>
    @endif
</div>
