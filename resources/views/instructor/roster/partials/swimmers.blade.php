{{--
    The booked swimmers (bookings not cancelled) of the chosen session: class number and Final test tag, Present / Absent,
    a remark and the skill level, all saved by one Save attendance button. Pass / Not passed sit on the final test row.
--}}
<x-card :title="'Swimmers ('.count($rows).' / '.$session->capacity.')'" :padded="false" data-roster="{{ $session->id }}">
    @if ($canMark && count($rows) > 0)
        <x-slot:actions>
            <x-button form="attendance-form" busy-label="Saving…" data-save-attendance>Save attendance</x-button>
        </x-slot>
    @endif

    @unless ($canMark)
        <p class="border-t border-border px-5 py-3 text-xs text-muted" data-not-yet>Attendance can be marked from the day of the class.</p>
    @endunless

    <form id="attendance-form" method="POST" action="{{ route('instructor.attendance.store', $session) }}">
        @csrf
    </form>

    <x-table :headers="['Swimmer', 'Class', 'Attendance', 'Progress remark', 'Skill level']" empty-message="Nobody is booked on this class.">
        @foreach ($rows as $row)
            @include('instructor.roster.partials.row', ['booking' => $row['booking']])
        @endforeach
    </x-table>
</x-card>

@foreach ($rows as $row)
    @if ($row['final'] && $canMark)
        @foreach (['passed', 'not_passed'] as $result)
            <form id="test-{{ $result }}-{{ $row['booking']->id }}" method="POST" action="{{ route('instructor.test-result.store', $row['booking']) }}" class="hidden">
                @csrf
                <input type="hidden" name="result" value="{{ $result }}">
            </form>
        @endforeach
    @endif
@endforeach
