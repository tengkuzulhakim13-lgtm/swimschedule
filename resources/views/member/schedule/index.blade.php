{{-- My schedule (Figma S5): Upcoming / Past / Cancelled tabs, the one-day rule banner, own swimmers' classes; Download and Print. --}}
@php
    $titles = ['upcoming' => 'Upcoming classes', 'past' => 'Past classes', 'cancelled' => 'Cancelled classes'];
@endphp

<x-layouts::app title="My schedule" subtitle="Upcoming classes for your swimmers">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('member.schedule.print', ['tab' => $tab])" target="_blank" data-no-print data-download>Download schedule</x-button>
        <x-button variant="secondary" type="button" x-data="printPage" x-on:click="print()" data-no-print data-print>Print</x-button>
    </x-slot>

    <nav class="flex flex-wrap gap-2" aria-label="Schedule tabs" data-no-print>
        @foreach ($titles as $key => $label)
            <x-chip :href="route('member.schedule', ['tab' => $key])" :active="$tab === $key" data-tab="{{ $key }}">{{ ucfirst($key) }}</x-chip>
        @endforeach
    </nav>

    @if (session('status'))
        <x-banner data-no-print>{{ session('status') }}</x-banner>
    @endif
    @if (session('error'))
        <x-banner type="error" data-no-print>{{ session('error') }}</x-banner>
    @endif
    @include('member.schedule.partials.book-more')

    <x-banner data-no-print data-one-day-rule>Classes can be rescheduled or cancelled at least one day before the class.</x-banner>

    <x-card :title="$titles[$tab]" :padded="false" data-schedule>
        @include('member.schedule.partials.table', ['printable' => false])
    </x-card>
</x-layouts::app>
