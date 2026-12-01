{{-- Admin dashboard (Figma 02): four numbers and today's classes, all from DashboardService. Each number links to its list. --}}
<x-layouts::app title="Dashboard" subtitle="Overview of classes, bookings and payments">
    <div class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-4" data-stats>
        <x-stat-card label="Active instructors" :value="$activeInstructors" caption="Approved and teaching" icon="badge" :href="route('admin.instructors.index')" />
        <x-stat-card label="Classes today" :value="$classesToday" :caption="$todaysClasses->sum('bookings_count').' swimmers booked'" icon="calendar" :href="route('admin.sessions.index')" />
        <x-stat-card label="Bookings this week" :value="$bookingsThisWeek" :caption="$week[0]->format('j M').' – '.$week[1]->format('j M')" icon="clipboard" :href="route('admin.bookings.index')" />
        <x-stat-card label="Pending payments" :value="$pendingPayments['count']" :caption="'RM '.$pendingPayments['amount'].' waiting for your check'" icon="wallet" :href="route('admin.payments.index', ['status' => 'pending_verification'])" :tone="$pendingPayments['count'] > 0 ? 'attention' : 'default'" />
    </div>

    <x-card title="Today's classes" :padded="false">
        <x-table :headers="['Time', 'Class', 'Instructor', 'Pool', 'Booked', 'Status']" empty-message="No classes today.">
            @foreach ($todaysClasses as $session)
                <tr>
                    <x-table.cell muted class="whitespace-nowrap">{{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }} - {{ Carbon\Carbon::parse($session->end_time)->format('g:i A') }}</x-table.cell>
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
