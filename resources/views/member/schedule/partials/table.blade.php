{{-- The schedule table (screen and print view). $printable hides the Actions column. --}}
@php
    $headers = ['Date', 'Swimmer', 'Class', 'Instructor', 'Pool', 'Status'];
    $empty = ['upcoming' => 'No upcoming classes. Book a class to get started.', 'past' => 'No past classes yet.', 'cancelled' => 'No cancelled classes.'][$tab];
@endphp

<x-table :headers="$printable || $tab !== 'upcoming' ? $headers : [...$headers, 'Actions']" :empty-message="$empty">
    @foreach ($bookings as $booking)
        @include('member.schedule.partials.row')
    @endforeach
    @if (! $printable && $tab === 'upcoming')
        <x-slot:empty><x-button variant="secondary" :href="route('member.book.package')">Book a class</x-button></x-slot>
    @endif
</x-table>
