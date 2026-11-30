{{--
    Banner area above the sessions table and form: a refused save because of a conflict (K1: the same
    instructor or pool at an overlapping time; the message names the other session) and holiday warnings.
--}}
@if (session('conflict') || session('holiday_warning'))
    <div class="space-y-3" data-banner-area>
        @if (session('conflict'))
            <x-banner type="error" data-conflict-banner>{{ session('conflict') }}</x-banner>
        @endif

        @if (session('holiday_warning'))
            <x-banner type="warning" data-holiday-banner>{{ session('holiday_warning') }}</x-banner>
        @endif
    </div>
@endif
