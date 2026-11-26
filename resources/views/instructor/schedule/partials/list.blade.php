{{-- List view: the month's own sessions with booked / capacity and status (cancelled shown as cancelled); holidays noted. --}}
<x-table :headers="['Date', 'Time', 'Class', 'Pool', 'Booked', 'Status']" empty-message="No classes this month.">
    @foreach ($sessions as $session)
        <tr data-session="{{ $session->id }}">
            <x-table.cell muted class="whitespace-nowrap">
                {{ $session->session_date->format('D j M') }}
                @if ($holidays[$session->session_date->toDateString()] ?? null)
                    <span class="block text-xs text-warning">Public holiday: {{ $holidays[$session->session_date->toDateString()] }}</span>
                @endif
            </x-table.cell>
            <x-table.cell muted class="whitespace-nowrap">{{ substr($session->start_time, 0, 5) }} - {{ substr($session->end_time, 0, 5) }}</x-table.cell>
            <x-table.cell>{{ $session->skillLevel->name }}</x-table.cell>
            <x-table.cell muted>{{ $session->pool->name }}</x-table.cell>
            <x-table.cell muted>{{ $session->bookings_count }} / {{ $session->capacity }}</x-table.cell>
            <x-table.cell><x-session-status-badge :session="$session" /></x-table.cell>
        </tr>
    @endforeach
</x-table>
