{{-- Instructor dashboard (Figma I1): own numbers, own upcoming classes, alerts and announcements. --}}
<x-layouts::app title="Dashboard" subtitle="Your classes and updates">
    @if (Route::has('instructor.availability.index'))
        <x-slot:actions>
            <x-button variant="secondary" :href="route('instructor.availability.index')">Set availability</x-button>
        </x-slot>
    @endif

    <div class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-4" data-stats>
        <x-stat-card label="Classes this week" :value="$stats['week']" :caption="$stats['weekDays'].' '.Str::plural('day', $stats['weekDays'])" icon="calendar" :href="route('instructor.schedule')" />
        <x-stat-card label="Swimmers" :value="$stats['swimmers']" caption="In your classes from today" icon="users" />
        <x-stat-card label="Attendance to mark" :value="$stats['toMark']" caption="Past classes" icon="list-check" :href="route('instructor.roster')" :tone="$stats['toMark'] > 0 ? 'attention' : 'default'" />
        <x-stat-card
            label="Next class"
            :value="$stats['next'] ? Carbon\Carbon::parse($stats['next']->start_time)->format('g:i A') : 'None'"
            icon="clock"
            :caption="$stats['next'] ? ($stats['next']->session_date->isToday() ? 'Today' : $stats['next']->session_date->format('D j M')).', '.$stats['next']->pool->name : 'No classes coming up'"
        />
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        @include('instructor.partials.upcoming-classes')
        @include('instructor.partials.alerts')
    </div>
</x-layouts::app>
