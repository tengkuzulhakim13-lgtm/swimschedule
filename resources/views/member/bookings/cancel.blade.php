{{-- Cancel a class, confirmation step (H7): the class, what cancelling does, then confirm or keep it. --}}
<x-layouts::app title="Cancel this class?" subtitle="Check the class below before you cancel it" current-path="user/schedule">
    <x-change-rule-banner />
    @if ($tooLate)
        <x-banner type="error" data-too-late>{{ $tooLate }}</x-banner>
    @endif

    @include('member.bookings.partials.class-summary', ['title' => 'Class to cancel'])

    <x-card>
        <p class="text-sm text-ink">The booking is cancelled and kept in your history (My schedule, Cancelled tab); the seat is freed for another swimmer. A cancelled class can be booked again later from the same package.</p>
        <form method="POST" action="{{ route('member.bookings.cancel.store', $booking) }}" class="mt-5 flex flex-wrap justify-end gap-3">
            @csrf
            <x-button variant="secondary" :href="route('member.schedule')">Keep the class</x-button>
            @unless ($tooLate)
                <x-confirm-action label="Yes, cancel this class" trigger="button" title="Cancel this class?" confirm="Cancel the class" data-confirm-cancel>
                    The seat is freed for another swimmer. This cannot be undone, but the class can be booked again later from the same package.
                </x-confirm-action>
            @endunless
        </form>
    </x-card>
</x-layouts::app>
