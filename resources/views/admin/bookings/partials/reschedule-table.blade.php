{{-- Reschedule requests: swimmer and member, class, current slot, requested slot, status and actions. --}}
<x-card title="Reschedule requests" :padded="false" data-table="reschedule">
    <x-table :headers="['Swimmer', 'Class', 'Current slot', 'Requested slot', 'Status', 'Actions']" empty-message="No reschedule requests. Requests from users appear here for you to approve or reject.">
        @foreach ($rows as $reschedule)
            <tr data-reschedule="{{ $reschedule->id }}">
                <x-table.cell>
                    {{ $reschedule->booking->swimmer->full_name }}
                    <span class="block text-xs text-muted">{{ $reschedule->booking->swimmer->member->full_name }}</span>
                </x-table.cell>
                <x-table.cell muted>{{ $reschedule->booking->classSession->skillLevel->name }}</x-table.cell>
                <x-table.cell muted><x-date-time :date="$reschedule->booking->classSession->session_date" :time="$reschedule->booking->classSession->start_time" /></x-table.cell>
                <x-table.cell muted><x-date-time :date="$reschedule->requested_date" :time="$reschedule->requested_time" /></x-table.cell>
                <x-table.cell><x-badge :status="$reschedule->status->value" /></x-table.cell>
                <x-table.actions>
                    @include('admin.bookings.partials.reschedule-actions')
                </x-table.actions>
            </tr>
        @endforeach
    </x-table>
</x-card>
