@php
    // Sample data only. Real holidays come from the public_holidays table (Phase J sync).
    $sampleHolidays = ['2026-10-20' => 'Sample holiday', '2026-10-30' => 'Sample holiday'];
    $slots = collect(['07', '08', '09', '14', '15', '16', '21', '22', '23', '28', '29', '30'])
        ->mapWithKeys(fn ($day) => ["2026-10-{$day}" => ['4 - 5 PM']])->all();
    $events = [
        ['date' => '2026-10-28', 'time' => '16:00', 'title' => 'Beginner', 'subtitle' => 'Pool A'],
        ['date' => '2026-10-29', 'time' => '16:00', 'title' => 'Beginner', 'subtitle' => 'Pool A'],
        ['date' => '2026-10-27', 'time' => '17:00', 'title' => 'Coaching', 'subtitle' => 'Pool B'],
        ['date' => '2026-10-28', 'time' => '17:00', 'title' => 'Intermediate', 'subtitle' => 'Pool A'],
        ['date' => '2026-10-30', 'time' => '18:00', 'title' => 'Competitive', 'subtitle' => 'Pool C'],
    ];
@endphp

<x-styleguide.section title="Calendars" description="x-calendar.month (days with slot labels, selected day) and x-calendar.week (days across, time rows down). Both mark public holidays passed in :holidays.">
    <x-card>
        <x-calendar.month month="2026-10" :slots="$slots" :holidays="$sampleHolidays" selected="2026-10-28" prev-href="#" next-href="#" />
    </x-card>

    <x-card class="mt-6">
        <x-calendar.week start="2026-10-26" :times="['16:00', '17:00', '18:00']" :events="$events" :holidays="$sampleHolidays" prev-href="#" next-href="#" />
    </x-card>
</x-styleguide.section>
