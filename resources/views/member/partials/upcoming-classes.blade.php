{{-- The member's swimmers' next five classes (Figma S1 "Upcoming classes"; the swimmer's name under the class, because one account can hold several swimmers). --}}
<x-card title="Upcoming classes" :padded="false" data-upcoming>
    @if (Route::has('member.schedule'))
        <x-slot:actions><a href="{{ route('member.schedule') }}" class="hover:underline">View schedule</a></x-slot>
    @endif

    <x-table :headers="['Date', 'Time', 'Class', 'Instructor', 'Pool', 'Status']" empty-message="No classes coming up.">
        @foreach ($upcoming as $booking)
            @php($session = $booking->classSession)
            <tr data-booking="{{ $booking->id }}">
                <x-table.cell muted class="whitespace-nowrap">{{ $session->session_date->isToday() ? 'Today' : $session->session_date->format('D j M') }}</x-table.cell>
                <x-table.cell muted class="whitespace-nowrap">{{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }}</x-table.cell>
                <x-table.cell class="whitespace-nowrap"><span class="font-medium">{{ $session->skillLevel->name }}</span><span class="block text-xs text-muted" data-swimmer>{{ $booking->swimmer->full_name }}</span></x-table.cell>
                <x-table.cell muted class="whitespace-nowrap">{{ $session->instructor->full_name }}</x-table.cell>
                <x-table.cell muted class="whitespace-nowrap">{{ $session->pool->name }}</x-table.cell>
                <x-table.cell><x-badge :status="$booking->status->value" /></x-table.cell>
            </tr>
        @endforeach
        <x-slot:empty><x-button variant="secondary" :href="route('member.book.package')">Book a class</x-button></x-slot>
    </x-table>
</x-card>
