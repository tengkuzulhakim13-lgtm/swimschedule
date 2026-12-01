{{-- Attendance summary per skill level for the chosen month. --}}
<x-card title="Attendance summary" :padded="false" data-summary>
    <x-table :headers="['Class', 'Sessions', 'Booked', 'Present', 'Absent', 'Attendance']" empty-message="No classes in this month.">
        @foreach ($summary as $row)
            <tr data-level="{{ $row['level'] }}">
                <x-table.cell>{{ $row['level'] }}</x-table.cell>
                <x-table.cell muted>{{ $row['sessions'] }}</x-table.cell>
                <x-table.cell muted>{{ $row['booked'] }}</x-table.cell>
                <x-table.cell muted>{{ $row['present'] }}</x-table.cell>
                <x-table.cell muted>{{ $row['absent'] }}</x-table.cell>
                <x-table.cell muted>{{ $row['rate'] === null ? 'Not marked yet' : $row['rate'].'%' }}</x-table.cell>
            </tr>
        @endforeach
    </x-table>
</x-card>
