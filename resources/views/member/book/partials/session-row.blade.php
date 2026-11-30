{{-- One available class: chosen mark, date (with a holiday label), time, instructor, pool, seats left, then Select / Remove / Join waitlist. --}}
@php
    $chosen = in_array($session->id, $chosenIds, true);
    $seatsLeft = max(0, $session->capacity - $session->booked_count);
    $holiday = $holidays[$session->session_date->toDateString()] ?? null;
@endphp

<tr data-session="{{ $session->id }}" @if ($chosen) data-chosen @endif>
    <x-table.cell class="w-10">
        <span @class(['inline-flex size-4 items-center justify-center rounded border text-white', 'border-primary bg-primary' => $chosen, 'border-border' => ! $chosen])>
            @if ($chosen)
                <svg aria-hidden="true" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.5" class="size-3"><path d="M3.5 8.5l3 3 6-7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span class="sr-only">Chosen</span>
            @endif
        </span>
    </x-table.cell>
    <x-table.cell class="whitespace-nowrap">
        <span class="font-medium">{{ $session->session_date->format('D j M') }}</span>
        @if ($finalTestId === $session->id)
            <span class="ml-1 rounded-full bg-primary-soft px-2 py-0.5 text-xs font-semibold text-primary" data-final-test>Final test</span>
        @endif
        @if ($holiday)
            <span class="block text-xs text-warning" data-holiday>Public holiday: {{ $holiday }}</span>
        @endif
    </x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $session->instructor->full_name }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $session->pool->name }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">
        @if ($seatsLeft === 0)
            <x-badge status="full" />
        @else
            {{ $seatsLeft }} left
        @endif
    </x-table.cell>
    <x-table.actions>
        @if ($chosen)
            <form method="POST" action="{{ route('member.book.sessions.remove') }}">
                @csrf
                <input type="hidden" name="session_id" value="{{ $session->id }}">
                <x-table.action variant="danger" data-remove>Remove</x-table.action>
            </form>
        @elseif (in_array($session->id, $bookedIds, true))
            <span class="text-sm text-muted">Already booked</span>
        @elseif (isset($waitlisted[$session->id]))
            <span class="text-sm text-muted" data-on-waitlist>On waitlist (#{{ $waitlisted[$session->id] }})</span>
        @elseif ($seatsLeft === 0)
            <form method="POST" action="{{ route('member.waitlist.store') }}">
                @csrf
                <input type="hidden" name="session_id" value="{{ $session->id }}">
                <x-table.action data-waitlist>Join waitlist</x-table.action>
            </form>
        @else
            <form method="POST" action="{{ route('member.book.sessions.select') }}">
                @csrf
                <input type="hidden" name="session_id" value="{{ $session->id }}">
                <x-table.action data-select>Select</x-table.action>
            </form>
        @endif
    </x-table.actions>
</tr>
