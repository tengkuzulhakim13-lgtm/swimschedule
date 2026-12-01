{{-- Table cell: <x-table.cell>Aisha</x-table.cell>, <x-table.cell muted>aisha@example.com</x-table.cell> --}}
@props(['muted' => false])

<td {{ $attributes->class(['px-5 py-3', 'text-muted' => $muted, 'text-ink' => ! $muted]) }}>{{ $slot }}</td>
