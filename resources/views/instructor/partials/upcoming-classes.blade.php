{{-- The instructor's next five classes (Figma I1 "Upcoming classes"). --}}
<x-card title="Upcoming classes" :padded="false" data-upcoming>
    @if (Route::has('instructor.schedule'))
        <x-slot:actions><a href="{{ route('instructor.schedule') }}" class="hover:underline">View schedule</a></x-slot>
    @endif

    <x-table :headers="['Date', 'Time', 'Class', 'Pool', 'Booked', 'Actions']" empty-message="No classes coming up.">
        @foreach ($upcoming as $session)
            <tr data-session="{{ $session->id }}">
                <x-table.cell muted class="whitespace-nowrap">{{ $session->session_date->isToday() ? 'Today' : $session->session_date->format('D j M') }}</x-table.cell>
                <x-table.cell muted class="whitespace-nowrap">{{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }}</x-table.cell>
                <x-table.cell>{{ $session->skillLevel->name }}</x-table.cell>
                <x-table.cell muted>{{ $session->pool->name }}</x-table.cell>
                <x-table.cell muted>{{ $session->bookings_count }} / {{ $session->capacity }}</x-table.cell>
                <x-table.actions>
                    @if (Route::has('instructor.roster'))
                        <x-table.action :href="route('instructor.roster', ['session' => $session->id])">Roster</x-table.action>
                    @endif
                </x-table.actions>
            </tr>
        @endforeach
    </x-table>
</x-card>
