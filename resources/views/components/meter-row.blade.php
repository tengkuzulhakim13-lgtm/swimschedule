{{--
    One labelled horizontal bar with its value (Figma A7 instructor workload):
    <x-meter-row label="Aisha Rahman" :value="12" :max="12" />
    The bar length is value / max; a zero value shows a thin stub.
--}}
@props(['label', 'value', 'max'])

<div {{ $attributes->class('grid grid-cols-[8rem_minmax(0,1fr)_2.5rem] items-center gap-3 text-sm') }}>
    <span class="truncate text-ink">{{ $label }}</span>
    <span class="h-2.5 rounded-full bg-page" aria-hidden="true">
        <span class="block h-full rounded-full bg-accent" style="width: {{ $max > 0 && $value > 0 ? round($value / $max * 100, 1) : 1 }}%"></span>
    </span>
    <span class="text-muted">{{ $value }}</span>
</div>
