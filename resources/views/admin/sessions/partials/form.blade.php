{{--
    Session fields (Figma A4 "Create session"): skill level, active instructor, pool, date, start and end time, capacity.
    Needs $options (formOptions), $action, $method, $submit and $session (null when creating).
    A warning shows as soon as the date is a stored public holiday; the session can still be saved.
--}}
@php
    $date = old('session_date', $session?->session_date?->toDateString() ?? '');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4" novalidate x-data="holidayWarning(@js($options['holidays']), @js($date))">
    @csrf
    @method($method)

    <x-form.select name="skill_level_id" label="Skill level" :options="$options['skillLevels']" :selected="$session?->skill_level_id" placeholder="Select level" required />
    <x-form.select name="instructor_id" label="Instructor" :options="$options['instructors']" :selected="$session?->instructor_id" placeholder="Select instructor" hint="Only active instructors can be chosen." required />
    <x-form.select name="pool_id" label="Pool" :options="$options['pools']" :selected="$session?->pool_id" placeholder="Select pool" required />

    <div class="grid grid-cols-2 gap-3">
        <x-form.input name="session_date" label="Date" type="date" :value="$date" x-model="date" required />
        <x-form.input name="start_time" label="Start time" type="time" :value="$session ? substr($session->start_time, 0, 5) : '16:00'" required />
        <x-form.input name="end_time" label="End time" type="time" :value="$session ? substr($session->end_time, 0, 5) : '17:00'" required />
        <x-form.input name="capacity" label="Capacity" type="number" min="1" max="100" :value="$session?->capacity ?? 6" required />
    </div>

    <template x-if="holiday">
        <x-banner type="warning" data-holiday-live>
            <span x-text="'This date is a public holiday (' + holiday + '). You can still save the session.'"></span>
        </x-banner>
    </template>

    <x-button class="w-full" busy-label="Checking for clashes…">{{ $submit }}</x-button>
</form>
