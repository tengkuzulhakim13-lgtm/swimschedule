{{--
    Single-series vertical bar chart in plain HTML/CSS (no chart library):
    <x-bar-chart :bars="[['label' => '2 Nov', 'value' => 12], ...]" caption="Bookings per week" unit="bookings" />
    Bars share one baseline, have 4px rounded tops and a 2px gap; each shows its value above it and a
    hover title. A visually hidden table gives the same numbers to screen readers.
--}}
@props(['bars', 'caption', 'unit' => ''])

@php
    $max = max(1, ...array_column($bars, 'value'));
@endphp

<figure {{ $attributes }}>
    <div class="flex h-48 items-end justify-center gap-4 border-b border-border px-2" aria-hidden="true">
        @foreach ($bars as $bar)
            <div class="flex h-full w-14 flex-col items-center justify-end" title="{{ $bar['label'] }}: {{ $bar['value'] }} {{ $unit }}" data-bar="{{ $bar['value'] }}">
                <span class="mb-1 text-xs font-semibold text-ink">{{ $bar['value'] }}</span>
                <span class="block w-full rounded-t bg-primary transition-opacity hover:opacity-80" style="height: {{ round($bar['value'] / $max * 100, 1) }}%"></span>
            </div>
        @endforeach
    </div>
    <div class="flex justify-center gap-4 px-2 pt-2" aria-hidden="true">
        @foreach ($bars as $bar)
            <span class="w-14 text-center text-xs text-muted">{{ $bar['label'] }}</span>
        @endforeach
    </div>

    <table class="sr-only">
        <caption>{{ $caption }}</caption>
        <thead><tr><th scope="col">Week of</th><th scope="col">{{ ucfirst($unit) }}</th></tr></thead>
        <tbody>
            @foreach ($bars as $bar)
                <tr><th scope="row">{{ $bar['label'] }}</th><td>{{ $bar['value'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
</figure>
