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
--}}
@props(['headers' => [], 'emptyMessage' => 'Nothing to show yet.'])

<div {{ $attributes->class('relative overflow-x-auto') }} data-table-scroll>
    <table class="w-full text-left text-sm">
        <thead class="bg-page">
            <tr>
                @foreach ($headers as $header)
                    <th scope="col" class="px-5 py-3 text-xs font-medium whitespace-nowrap text-muted">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @if ($slot->isEmpty())
                <tr>
                    <td colspan="{{ max(count($headers), 1) }}" class="px-5 py-10 text-center">
                        <p class="text-muted" data-empty-state>{{ $emptyMessage }}</p>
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
