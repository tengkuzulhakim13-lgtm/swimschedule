{{-- All bookings: swimmer and member, package, class, slot, instructor, payment, status and actions. --}}
<x-card title="All bookings" :padded="false" data-table="all">
    <x-table :headers="['Swimmer', 'Package', 'Class', 'Date', 'Instructor', 'Payment', 'Status', 'Actions']" empty-message="No bookings yet. Bookings appear here when users book classes.">
        @foreach ($rows as $booking)
            <tr data-booking="{{ $booking->id }}">
                <x-table.cell>
                    {{ $booking->swimmer->full_name }}
                    <span class="block text-xs text-muted">{{ $booking->swimmer->member->full_name }}</span>
                </x-table.cell>
                <x-table.cell muted>{{ $booking->enrolment->package->name }}</x-table.cell>
                <x-table.cell muted>{{ $booking->classSession->skillLevel->name }}</x-table.cell>
                <x-table.cell muted><x-date-time :date="$booking->classSession->session_date" :time="$booking->classSession->start_time" /></x-table.cell>
                <x-table.cell muted class="whitespace-nowrap">{{ $booking->classSession->instructor->full_name }}</x-table.cell>
                <x-table.cell>
                    @if ($booking->enrolment->payment)
                        <x-badge :status="$booking->enrolment->payment->status->badge()" />
                    @endif
                </x-table.cell>
                <x-table.cell><x-badge :status="$booking->status->value" /></x-table.cell>
                <x-table.actions>
                    @include('admin.bookings.partials.booking-actions')
                </x-table.actions>
            </tr>
        @endforeach
    </x-table>
</x-card>
