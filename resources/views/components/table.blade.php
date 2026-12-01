{{--
    Data table:
    <x-table :headers="['Name', 'Email', 'Status', 'Actions']" empty-message="No users yet.">
        @foreach ($users as $user)
            <tr>
                <x-table.cell>{{ $user->name }}</x-table.cell>
                ...
                <x-table.actions><x-table.action href="...">Edit</x-table.action></x-table.actions>
            </tr>
        @endforeach
        <x-slot:empty><x-button href="...">Add user</x-button></x-slot>
    </x-table>
    When the loop renders no rows, the empty-state message (and optional "empty" slot) is shown.
    A last header named "Actions" (or "Action") stays pinned to the right edge (with <x-table.actions>), so row actions are
    visible even when a narrow screen scrolls the other columns sideways. The scroll box shows a soft shadow on
    the side that has more columns (app.css, [data-table-scroll]).
--}}
@props(['headers' => [], 'emptyMessage' => 'Nothing to show yet.'])

@php
    $headers = array_values($headers);
    $pinLast = in_array(end($headers), ['Actions', 'Action'], true);
@endphp

<div {{ $attributes->class('relative overflow-x-auto') }} data-table-scroll>
    <table class="w-full text-left text-sm max-sm:[&_td]:whitespace-nowrap">
        <thead class="bg-page">
            <tr>
                @foreach ($headers as $header)
                    <th scope="col" @class([
                        'px-4 py-3 text-xs font-semibold whitespace-nowrap text-muted first:pl-5 last:pr-5',
                        'sticky right-0 bg-page' => $pinLast && $loop->last,
                    ]) @if ($pinLast && $loop->last) data-pinned @endif>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @if ($slot->isEmpty())
                <tr>
                    <td colspan="{{ max(count($headers), 1) }}" class="px-5 py-10 text-center">
                        <x-icon name="inbox" class="mx-auto size-8 text-muted" />
                        <p class="mt-2 text-muted" data-empty-state>{{ $emptyMessage }}</p>
                        @isset($empty)
                            <div class="mt-4">{{ $empty }}</div>
                        @endisset
                    </td>
                </tr>
            @else
                {{ $slot }}
            @endif
        </tbody>
    </table>
</div>
