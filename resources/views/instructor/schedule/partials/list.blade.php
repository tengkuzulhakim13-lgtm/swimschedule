{{-- List view: the month's own sessions with booked / capacity, status (cancelled shown as cancelled) and a Roster link; holidays noted. --}}
<x-table :headers="['Date', 'Time', 'Class', 'Pool', 'Booked', 'Status', 'Actions']" empty-message="No classes this month.">
    @foreach ($sessions as $session)
        <tr data-session="{{ $session->id }}">
            <x-table.cell muted class="whitespace-nowrap">
                {{ $session->session_date->format('D j M') }}
                @if ($holidays[$session->session_date->toDateString()] ?? null)
                    <span class="block text-xs text-warning">Public holiday: {{ $holidays[$session->session_date->toDateString()] }}</span>
                @endif
            </x-table.cell>
            <x-table.cell muted class="whitespace-nowrap">{{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }} - {{ Carbon\Carbon::parse($session->end_time)->format('g:i A') }}</x-table.cell>
            <x-table.cell>{{ $session->skillLevel->name }}</x-table.cell>
            <x-table.cell muted>{{ $session->pool->name }}</x-table.cell>
            <x-table.cell muted>{{ $session->bookings_count }} / {{ $session->capacity }}</x-table.cell>
            <x-table.cell><x-session-status-badge :session="$session" /></x-table.cell>
            <x-table.actions>
                @can('viewRoster', $session)
                    <x-table.action :href="route('instructor.roster', ['session' => $session->id])">Roster</x-table.action>
                @endcan
            </x-table.actions>
        </tr>
    @endforeach
</x-table>
