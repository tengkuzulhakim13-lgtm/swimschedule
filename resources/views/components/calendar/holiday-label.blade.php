{{-- Small public holiday label on a calendar day: <x-calendar.holiday-label name="Merdeka Day" />. On phones it is an amber dot (the name stays for screen readers and is listed under the month). --}}
@props(['name'])

<span aria-hidden="true" class="inline-block size-2 rounded-full bg-warning sm:hidden"></span>
<span {{ $attributes->class('sr-only truncate rounded px-1.5 py-0.5 text-[11px] leading-4 font-semibold bg-warning-soft text-warning sm:not-sr-only sm:block') }} title="Public holiday: {{ $name }}">
    <span class="sr-only">Public holiday: </span>{{ $name }}
</span>
