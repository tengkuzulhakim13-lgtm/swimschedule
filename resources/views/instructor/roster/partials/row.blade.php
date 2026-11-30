{{-- One booked swimmer: name, class number (Final test), Present / Absent, remark, skill level, and Pass / Not passed on the final test. --}}
<tr data-booking="{{ $booking->id }}">
    <x-table.cell>
        {{ $booking->swimmer->full_name }}
        <span class="block text-xs text-muted">{{ $booking->swimmer->member->full_name }}</span>
    </x-table.cell>
    <x-table.cell class="whitespace-nowrap">
        @include('instructor.roster.partials.class-number')
        @if ($row['final'] && $canMark)
            @include('instructor.roster.partials.test-buttons')
        @endif
    </x-table.cell>
    <x-table.cell>
        <x-attendance-toggle :name="'attendance['.$booking->id.']'" :value="$booking->attendance_status?->value" :label="'Attendance for '.$booking->swimmer->full_name" form="attendance-form" :disabled="! $canMark" />
    </x-table.cell>
    <x-table.cell>
        <label for="remark-{{ $booking->id }}" class="sr-only">Progress remark for {{ $booking->swimmer->full_name }}</label>
        <input id="remark-{{ $booking->id }}" name="remark[{{ $booking->id }}]" form="attendance-form" value="{{ $booking->progress_remark }}" placeholder="Add remark" maxlength="500" @disabled(! $canMark)
            class="block w-full min-w-48 rounded-control border border-border bg-card px-3 py-1.5 text-sm text-ink placeholder:text-muted focus:border-primary focus:outline-2 focus:outline-offset-1 focus:outline-primary disabled:bg-page">
    </x-table.cell>
    <x-table.cell>
        <label for="level-{{ $booking->id }}" class="sr-only">Skill level of {{ $booking->swimmer->full_name }}</label>
        <select id="level-{{ $booking->id }}" name="level[{{ $booking->id }}]" form="attendance-form" @disabled(! $canMark)
            class="block rounded-control border border-border bg-card px-3 py-1.5 text-sm text-ink focus:border-primary focus:outline-2 focus:outline-offset-1 focus:outline-primary disabled:bg-page">
            @foreach ($levels as $id => $name)
                <option value="{{ $id }}" @selected((int) $booking->swimmer->skill_level_id === (int) $id)>{{ $name }}</option>
            @endforeach
        </select>
    </x-table.cell>
</tr>
