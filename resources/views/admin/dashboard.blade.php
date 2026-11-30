{{-- Admin dashboard (Figma 02): four numbers and today's classes, all from DashboardService. --}}
<x-layouts::app title="Dashboard" subtitle="Overview of classes, bookings and payments">
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" data-stats>
        <x-stat-card label="Active instructors" :value="$activeInstructors" caption="Approved and teaching" />
        <x-stat-card label="Classes today" :value="$classesToday" :caption="$todaysClasses->sum('bookings_count').' swimmers booked'" />
        <x-stat-card label="Bookings this week" :value="$bookingsThisWeek" :caption="$week[0]->format('j M').' – '.$week[1]->format('j M')" />
        <x-stat-card label="Pending payments" :value="$pendingPayments['count']" :caption="'RM '.$pendingPayments['amount'].' waiting for your check'" />
    </div>

    <x-card title="Today's classes" :padded="false">
        <x-table :headers="['Time', 'Class', 'Instructor', 'Pool', 'Booked', 'Status']" empty-message="No classes today.">
            @foreach ($todaysClasses as $session)
                <tr>
                    <x-table.cell muted class="whitespace-nowrap">{{ substr($session->start_time, 0, 5) }} - {{ substr($session->end_time, 0, 5) }}</x-table.cell>
                    <x-table.cell>{{ $session->skillLevel->name }}</x-table.cell>
                    <x-table.cell muted>{{ $session->instructor->full_name }}</x-table.cell>
                    <x-table.cell muted>{{ $session->pool->name }}</x-table.cell>
                    <x-table.cell muted>{{ $session->bookings_count }} / {{ $session->capacity }}</x-table.cell>
                    <x-table.cell><x-session-status-badge :session="$session" /></x-table.cell>
                </tr>
            @endforeach
            <x-slot:empty><x-button variant="secondary" :href="route('admin.sessions.index').'#create-session'">Create a session</x-button></x-slot>
        </x-table>
    </x-card>
</x-layouts::app>
