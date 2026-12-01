{{-- Attendance history: the swimmer's classes marked Present or Absent, newest first, with the instructor's remark. --}}
<x-card title="Attendance history" :padded="false" data-history>
    <x-table :headers="['Date', 'Class', 'Instructor', 'Attendance', 'Remark']" empty-message="No attendance marked yet.">
        @foreach ($progress['history'] as $booking)
            <tr data-history-row="{{ $booking->id }}">
                <x-table.cell class="whitespace-nowrap font-medium">{{ $booking->classSession->session_date->format('j M Y') }}</x-table.cell>
                <x-table.cell muted>
                    {{ $booking->classSession->skillLevel->name }}
                    @if ($booking->class_number)
                        <span class="block text-xs">Class {{ $booking->class_number }} of {{ $booking->enrolment->package->total_classes }}</span>
                    @endif
                </x-table.cell>
                <x-table.cell muted class="whitespace-nowrap">{{ $booking->classSession->instructor->full_name }}</x-table.cell>
                <x-table.cell><x-badge :status="$booking->attendance_status->value" /></x-table.cell>
                <x-table.cell muted>{{ $booking->progress_remark ?: 'No remark' }}</x-table.cell>
            </tr>
        @endforeach
    </x-table>
</x-card>
