{{-- Results of saving attendance and of Pass / Not passed. --}}
@if (session('status'))
    <x-banner>{{ session('status') }}</x-banner>
@endif
@if (session('error'))
    <x-banner type="error">{{ session('error') }}</x-banner>
@endif
