{{-- Last-column cell holding row actions: <x-table.actions> <x-table.action ...> ... </x-table.actions> --}}
<td {{ $attributes->class('px-5 py-4') }}>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">{{ $slot }}</div>
</td>
