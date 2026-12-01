{{-- Reports (Figma A7), read-only: month and level chips, four numbers, bookings per week, workload, attendance summary. --}}
<x-layouts::app title="Reports" subtitle="Bookings, attendance, class use and revenue for one month">
    <x-slot:actions>
        <x-button variant="secondary" type="button" disabled title="Export comes in a later step">Export PDF</x-button>
        <x-button type="button" disabled title="Export comes in a later step">Export Excel</x-button>
    </x-slot>

    @include('admin.reports.partials.filters')

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" data-stats>
        <x-stat-card label="Total bookings" :value="$stats['bookings']" :caption="$stats['cancelled'].' cancelled'" />
        <x-stat-card label="Attendance rate" :value="$stats['attendance'] === null ? 'None yet' : $stats['attendance'].'%'" :caption="'Present in '.$stats['present'].' of '.$stats['marked'].' marked'" />
        <x-stat-card label="Class utilization" :value="$stats['utilization'] === null ? 'None yet' : $stats['utilization'].'%'" :caption="$stats['bookings'].' of '.$stats['capacity'].' seats filled'" />
        <x-stat-card label="Revenue" :value="'RM '.$stats['revenue']" :caption="$stats['paid'].' paid '.Str::plural('package', $stats['paid'])" />
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-2">
        <x-card title="Bookings per week">
            <x-bar-chart :bars="$weeks" caption="Bookings per week, {{ $month->format('F Y') }}" unit="bookings" data-chart="weeks" />
        </x-card>

        <x-card title="Instructor workload (classes this month)" data-workload>
            @if (count($workload) === 0)
                <x-empty-state message="No instructors yet." />
            @endif
            <div class="space-y-3">
                @foreach ($workload as $row)
                    <x-meter-row :label="$row['name']" :value="$row['classes']" :max="max(1, $workload[0]['classes'] ?? 1)" />
                @endforeach
            </div>
        </x-card>
    </div>

    @include('admin.reports.partials.summary')
</x-layouts::app>
