{{-- Small public holiday label on a calendar day: <x-calendar.holiday-label name="Merdeka Day" /> --}}
@props(['name'])

<span {{ $attributes->class('block truncate rounded px-1.5 py-0.5 text-[11px] leading-4 font-semibold bg-warning-soft text-warning') }} title="Public holiday: {{ $name }}">
    <span class="sr-only">Public holiday: </span>{{ $name }}
</span>
