{{--
    Bar above a table. It is a GET form, so pressing Enter in the search box filters the page.
    <x-filter-bar :keep="['role']">
        <x-search-input ... />
        <x-chip ...>All roles</x-chip>
        <x-slot:end><x-chip>Status: All</x-chip></x-slot>
    </x-filter-bar>
    :keep lists query parameters (such as the active chip) to carry through a search.
--}}
@props(['action' => null, 'keep' => []])

<form method="GET" action="{{ $action ?? url()->current() }}" {{ $attributes->class('flex flex-wrap items-center gap-3') }}>
    @foreach ($keep as $key)
        @if (filled(request()->query($key)) && is_string(request()->query($key)))
            <input type="hidden" name="{{ $key }}" value="{{ request()->query($key) }}">
        @endif
    @endforeach

    {{ $slot }}

    @isset($end)
        <div class="flex items-center gap-2 sm:ms-auto">{{ $end }}</div>
    @endisset
</form>
