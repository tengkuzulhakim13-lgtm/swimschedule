{{-- Banner area above the sessions table: results, conflicts (the conflict check comes in Phase I) and holiday warnings. --}}
<div class="space-y-3" data-banner-area>
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif
    @if (session('conflict'))
        <x-banner type="error" data-conflict-banner>{{ session('conflict') }}</x-banner>
    @endif
    @if (session('holiday_warning'))
        <x-banner type="warning" data-holiday-banner>{{ session('holiday_warning') }}</x-banner>
    @endif
</div>
