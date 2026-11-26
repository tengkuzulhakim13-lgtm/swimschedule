{{--
    Banner area above the sessions table and form: results, conflicts and holiday warnings.
    The conflict check (same instructor or pool at an overlapping time) comes in Phase I; until then the
    conflict banner shows a placeholder message, in the place where real conflicts will appear.
--}}
<div class="space-y-3" data-banner-area>
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif

    @if (session('conflict'))
        <x-banner type="error" data-conflict-banner>{{ session('conflict') }}</x-banner>
    @else
        <x-banner type="info" data-conflict-banner data-placeholder>
            Conflict check is not switched on yet: before saving, check the table for the same instructor or pool at an overlapping time.
        </x-banner>
    @endif

    @if (session('holiday_warning'))
        <x-banner type="warning" data-holiday-banner>{{ session('holiday_warning') }}</x-banner>
    @endif
</div>
