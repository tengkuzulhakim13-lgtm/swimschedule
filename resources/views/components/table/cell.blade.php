{{-- Table cell: <x-table.cell>Aisha</x-table.cell>, <x-table.cell muted>aisha@example.com</x-table.cell> --}}
@props(['muted' => false])

<td {{ $attributes->class(['px-4 py-3 first:pl-5 last:pr-5', 'text-muted' => $muted, 'text-ink' => ! $muted]) }}>{{ $slot }}</td>
