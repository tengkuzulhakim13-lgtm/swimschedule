{{-- Reschedule and Cancel for an upcoming class (H7). A class with a pending reschedule request shows that instead of Reschedule. --}}
@if ($booking->rescheduleRequests->contains('status', App\Enums\RescheduleStatus::Pending))
    <span class="text-xs text-warning" data-reschedule-pending>Reschedule requested</span>
@else
    <x-table.action :href="route('member.bookings.reschedule', $booking)" data-reschedule>Reschedule</x-table.action>
@endif
<x-table.action variant="danger" :href="route('member.bookings.cancel', $booking)" data-cancel>Cancel</x-table.action>
