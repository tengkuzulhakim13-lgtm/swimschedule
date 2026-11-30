{{-- My schedule (Figma I3): Week, Month and List chips over the instructor's own sessions; holidays marked. --}}
<x-layouts::app title="My schedule" subtitle="Your teaching schedule" current-path="instructor/schedule">
    <nav aria-label="Schedule view" class="flex flex-wrap gap-3" data-views>
        @foreach (['week' => 'Week', 'month' => 'Month', 'list' => 'List'] as $key => $label)
            <x-chip :href="route('instructor.schedule', ['view' => $key, 'date' => $day->toDateString()])" :active="$view === $key">{{ $label }}</x-chip>
        @endforeach
    </nav>

    <x-card :padded="$view !== 'list'" :title="$view === 'list' ? $from->format('F Y') : null" data-view="{{ $view }}">
        @if ($view === 'list')
            <x-slot:actions>
                <a href="{{ $prev }}" class="hover:underline" aria-label="Previous month">&lt; Previous</a>
                <a href="{{ $next }}" class="hover:underline" aria-label="Next month">Next &gt;</a>
            </x-slot>
        @endif

        @if ($view !== 'list' && $sessions->isEmpty())
            <p class="mb-4 text-sm text-muted" data-empty-state>No classes {{ $view === 'week' ? 'this week' : 'this month' }}. Use the arrows to look at other dates.</p>
        @endif

        @if ($view === 'week')
            <x-calendar.week :start="$from" :times="$times" :events="$events" :holidays="$holidays" :prev-href="$prev" :next-href="$next" />
        @elseif ($view === 'month')
            <x-calendar.month :month="$from" :slots="$labels" :holidays="$holidays" :selected="today()" :prev-href="$prev" :next-href="$next" />
        @else
            @include('instructor.schedule.partials.list')
        @endif
    </x-card>
</x-layouts::app>
