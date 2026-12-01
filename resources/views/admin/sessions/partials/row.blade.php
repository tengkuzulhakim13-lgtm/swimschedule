{{-- One session in the table: date and time (holiday marked), class, instructor, pool, booked / capacity, status and actions. --}}
<tr data-session="{{ $session->id }}">
    <x-table.cell muted class="whitespace-nowrap" title="{{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }} - {{ Carbon\Carbon::parse($session->end_time)->format('g:i A') }}">
        {{ $session->session_date->format('j M') }}, {{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }}
        @if ($holiday)
            <span class="block max-w-44 text-xs whitespace-normal text-warning" data-holiday>Public holiday: {{ $holiday }}</span>
        @endif
    </x-table.cell>
    <x-table.cell class="font-medium whitespace-nowrap">{{ $session->skillLevel->name }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $session->instructor->full_name }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $session->pool->name }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $session->bookings_count }} / {{ $session->capacity }}</x-table.cell>
    <x-table.cell><x-session-status-badge :session="$session" /></x-table.cell>
    <x-table.actions>
        @can('update', $session)
            <x-table.action :href="route('admin.sessions.edit', $session)">Edit</x-table.action>
        @endcan
        @can('cancel', $session)
            <x-confirm-action :action="route('admin.sessions.cancel', $session)" label="Cancel" title="Cancel this session?" confirm="Cancel session">
                {{ $session->skillLevel->name }} on {{ $session->session_date->format('D j M') }} at {{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }} ({{ $session->pool->name }}).
                It stays in the list as cancelled. Members with a swimmer booked on it ({{ $session->bookings_count }} {{ Str::plural('booking', $session->bookings_count) }}) are told in the app and on Telegram.
            </x-confirm-action>
        @endcan
    </x-table.actions>
</tr>
