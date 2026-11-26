{{-- Member ("User") dashboard (Figma S1): own numbers, own swimmers' upcoming classes and announcements for members. --}}
@php
    $next = $stats['next']?->classSession;
    $enrolments = $stats['enrolments'];
@endphp

<x-layouts::app title="Dashboard" :subtitle="'Welcome back, '.$member->full_name">
    @if (Route::has('member.book.package'))
        <x-slot:actions>
            <x-button :href="route('member.book.package')">Book a class</x-button>
        </x-slot>
    @endif

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" data-stats>
        <x-stat-card label="Upcoming classes" :value="$stats['upcoming']"
            :caption="$next ? 'Next: '.$next->session_date->format('D j M').', '.Carbon\Carbon::parse($next->start_time)->format('g:i A') : 'No classes booked'" />
        <x-stat-card label="Classes left" :value="$stats['classesLeft']"
            :caption="match ($enrolments->count()) { 0 => 'No active package', 1 => $enrolments->first()->package->name, default => 'In '.$enrolments->count().' active packages' }" />
        <x-stat-card label="Attendance" :value="$stats['marked'] ? round($stats['present'] / $stats['marked'] * 100).'%' : '-'"
            :caption="$stats['marked'] ? $stats['present'].' of '.$stats['marked'].' '.Str::plural('class', $stats['marked']) : 'No classes marked yet'" />
        <x-stat-card label="Outstanding" :value="'RM '.number_format((float) $stats['outstanding'], 2)"
            :caption="$stats['outstandingCount'] ? $stats['outstandingCount'].' '.Str::plural('payment', $stats['outstandingCount']).' to settle' : 'All payments up to date'" />
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        @include('member.partials.upcoming-classes')
        @include('member.partials.announcements')
    </div>
</x-layouts::app>
