{{--
    Last-column cell holding row actions: <x-table.actions> <x-table.action ...> ... </x-table.actions>
    Pinned to the right edge (with the "Actions" header of <x-table>) and kept on one line.
--}}
<td {{ $attributes->class('sticky right-0 bg-card px-5 py-3 whitespace-nowrap') }} data-pinned>
    <div class="flex items-center gap-x-4">{{ $slot }}</div>
</td>
