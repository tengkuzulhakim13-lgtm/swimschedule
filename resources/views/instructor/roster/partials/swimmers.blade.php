{{-- The booked swimmers (bookings not cancelled): skill level, "Class N of M" with a Final test tag, attendance and remark. --}}
<x-card :title="'Swimmers ('.count($rows).' / '.$session->capacity.')'" :padded="false" data-roster="{{ $session->id }}">
    <x-table :headers="['Swimmer', 'Skill level', 'Class', 'Attendance', 'Progress remark']" empty-message="Nobody is booked on this class.">
        @foreach ($rows as $row)
            @php($booking = $row['booking'])
            <tr data-booking="{{ $booking->id }}">
                <x-table.cell>
                    {{ $booking->swimmer->full_name }}
                    <span class="block text-xs text-muted">{{ $booking->swimmer->member->full_name }}</span>
                </x-table.cell>
                <x-table.cell muted>{{ $booking->swimmer->skillLevel->name }}</x-table.cell>
                <x-table.cell class="whitespace-nowrap">
                    @include('instructor.roster.partials.class-number')
                </x-table.cell>
                <x-table.cell>
                    @if ($booking->attendance_status)
                        <x-badge :status="$booking->attendance_status->value" />
                    @else
                        <span class="text-xs text-muted">Not marked</span>
                    @endif
                </x-table.cell>
                <x-table.cell muted>{{ $booking->progress_remark ?? '-' }}</x-table.cell>
            </tr>
        @endforeach
    </x-table>
</x-card>
