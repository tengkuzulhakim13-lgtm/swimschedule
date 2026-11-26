{{-- Set availability (Figma 03): own month calendar (slots and public holidays) on the left; add or edit form and the day's slots on the right. --}}
<x-layouts::app title="Set availability" subtitle="Choose the days and time slots you can teach" current-path="instructor/availability">
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <x-card data-calendar>
            <x-calendar.month
                :month="$month"
                :slots="$slots"
                :holidays="$holidays"
                :selected="$day"
                :prev-href="route('instructor.availability.index', ['month' => $month->copy()->subMonth()->format('Y-m')])"
                :next-href="route('instructor.availability.index', ['month' => $month->copy()->addMonth()->format('Y-m')])"
                :day-href="route('instructor.availability.index', ['date' => '__DATE__'])"
            />
            <p class="mt-3 text-xs text-muted">Click a day to choose it. Public holidays are marked with their name.</p>
        </x-card>

        <div class="space-y-6">
            @include('instructor.availability.partials.form')
            @include('instructor.availability.partials.day-slots')
        </div>
    </div>
</x-layouts::app>
