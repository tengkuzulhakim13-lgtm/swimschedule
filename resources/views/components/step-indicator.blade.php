{{--
    Wizard steps (Figma S3): <x-step-indicator :steps="['Select package', 'Choose sessions', 'Payment']" :current="2" />
    Steps before "current" are done (tick), "current" is active, the rest are upcoming.
--}}
@props(['steps', 'current'])

@php
    $steps = array_values($steps);
@endphp

{{-- Phones: one short line instead of the three steps, which would wrap. --}}
<p class="text-sm font-medium text-muted sm:hidden" aria-hidden="true" data-step-compact>
    Step {{ (int) $current }} of {{ count($steps) }} · <span class="font-semibold text-ink">{{ $steps[(int) $current - 1] ?? '' }}</span>
</p>

<ol {{ $attributes->class('flex flex-wrap items-center gap-3 text-sm max-sm:sr-only') }} aria-label="Booking steps">
    @foreach ($steps as $index => $label)
        @php
            $number = $index + 1;
            $state = $number < $current ? 'done' : ($number === (int) $current ? 'active' : 'upcoming');
        @endphp

        @if ($index > 0)
            <li aria-hidden="true" @class(['h-0.5 w-12 rounded-full', 'bg-primary' => $number <= $current, 'bg-border' => $number > $current])></li>
        @endif

        <li data-state="{{ $state }}" @if ($state === 'active') aria-current="step" @endif class="flex items-center gap-2">
            <span @class([
                'inline-flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                'bg-primary text-white' => $state !== 'upcoming',
                'border border-border bg-card text-muted' => $state === 'upcoming',
            ])>
                @if ($state === 'done')
                    <svg aria-hidden="true" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" class="size-3.5"><path d="M3.5 8.5l3 3 6-7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                @else
                    {{ $number }}
                @endif
            </span>
            <span @class(['font-semibold text-ink' => $state === 'active', 'text-muted' => $state !== 'active'])>
                {{ $label }}<span class="sr-only"> ({{ $state === 'done' ? 'done' : ($state === 'active' ? 'current step' : 'not started') }})</span>
            </span>
        </li>
    @endforeach
</ol>
