{{-- Local-only preview of the booking wizard layout (B13). Query: ?step=1|2|3 --}}
@php
    $step = in_array((int) request('step'), [1, 2, 3], true) ? (int) request('step') : 2;
    $sessions = [
        ['Wed 28 Oct', '4:00 PM', 'Aisha Rahman', 'Pool A', '1 left', true],
        ['Thu 29 Oct', '4:00 PM', 'Aisha Rahman', 'Pool A', '3 left', true],
        ['Fri 30 Oct', '4:00 PM', 'Daniel Lim', 'Pool B', '4 left', false],
    ];
@endphp

<x-layouts::wizard :step="$step" current-path="user/book/sessions" user-name="Aina"
    title="Choose your sessions" subtitle="Learn to Swim - select 10 sessions. 2 of 10 selected.">
    <div class="flex flex-wrap gap-2.5">
        @foreach ([1, 2, 3] as $option)
            <x-chip :href="route('styleguide.wizard', ['step' => $option])" :active="$option === $step">Preview step {{ $option }}</x-chip>
        @endforeach
    </div>

    <x-banner type="warning">No instructor is available for Sun 1 Nov, 4:00 PM. Please choose another slot.</x-banner>

    <x-card title="Available sessions" :padded="false">
        <x-table :headers="['Date', 'Time', 'Instructor', 'Pool', 'Seats', 'Action']" empty-message="No sessions match these filters.">
            @foreach ($sessions as [$date, $time, $instructor, $pool, $seats, $chosen])
                <tr>
                    <x-table.cell>{{ $date }}</x-table.cell>
                    <x-table.cell muted>{{ $time }}</x-table.cell>
                    <x-table.cell muted>{{ $instructor }}</x-table.cell>
                    <x-table.cell muted>{{ $pool }}</x-table.cell>
                    <x-table.cell muted>{{ $seats }}</x-table.cell>
                    <x-table.actions>
                        <x-table.action href="#" :variant="$chosen ? 'danger' : 'primary'">{{ $chosen ? 'Remove' : 'Select' }}</x-table.action>
                    </x-table.actions>
                </tr>
            @endforeach
        </x-table>
    </x-card>

    <div class="flex justify-end gap-3">
        <x-button variant="secondary" href="#">Back</x-button>
        <x-button href="#">Continue to payment</x-button>
    </div>
</x-layouts::wizard>
