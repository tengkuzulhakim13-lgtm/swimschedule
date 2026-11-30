{{-- K2: the own swimmers' waitlist places for upcoming classes, with the position in each queue and Leave. --}}
<x-card title="Waitlist" :padded="false" data-no-print data-waitlist-card>
    <x-table :headers="['Class', 'Swimmer', 'Pool', 'Position', 'Actions']">
        @foreach ($waitlist as $entry)
            <tr data-waitlist-entry="{{ $entry->id }}">
                <x-table.cell class="whitespace-nowrap">
                    <x-date-time :date="$entry->classSession->session_date" :time="$entry->classSession->start_time" />
                    <span class="block text-xs text-muted">{{ $entry->classSession->skillLevel->name }}</span>
                </x-table.cell>
                <x-table.cell muted>{{ $entry->swimmer->full_name }}</x-table.cell>
                <x-table.cell muted>{{ $entry->classSession->pool->name }}</x-table.cell>
                <x-table.cell muted data-rank>#{{ $entry->rank }}</x-table.cell>
                <x-table.actions>
                    <x-confirm-action :action="route('member.waitlist.destroy', $entry)" method="DELETE" label="Leave" :title="'Leave the waitlist for '.$entry->swimmer->full_name.'?'" confirm="Leave waitlist">
                        {{ $entry->swimmer->full_name }} loses their place in the queue for this class.
                    </x-confirm-action>
                </x-table.actions>
            </tr>
        @endforeach
    </x-table>
    <p class="px-5 py-3 text-xs text-muted">When a seat opens, the first swimmer in the queue with an active package at that level and classes left is booked automatically.</p>
</x-card>
