{{-- Waitlist (K2): swimmer and member, class and slot, position in that class's queue. Places are given automatically when a seat frees. --}}
<x-card title="Waitlist" :padded="false" data-table="waitlist">
    <x-table :headers="['Swimmer', 'Class', 'Date', 'Position', 'Status']" empty-message="Nobody is waiting. Swimmers join the waitlist when a class is full.">
        @foreach ($rows as $entry)
            <tr data-waitlist="{{ $entry->id }}">
                <x-table.cell>
                    {{ $entry->swimmer->full_name }}
                    <span class="block text-xs text-muted">{{ $entry->swimmer->member->full_name }}</span>
                </x-table.cell>
                <x-table.cell muted>{{ $entry->classSession->skillLevel->name }}</x-table.cell>
                <x-table.cell muted><x-date-time :date="$entry->classSession->session_date" :time="$entry->classSession->start_time" /></x-table.cell>
                <x-table.cell muted data-rank>{{ $entry->rank }}</x-table.cell>
                <x-table.cell><x-badge status="waitlist" /></x-table.cell>
            </tr>
        @endforeach
    </x-table>
</x-card>
