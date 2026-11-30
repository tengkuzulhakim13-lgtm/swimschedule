{{--
    Reschedule and Cancel for an upcoming class (H7). After the notice cut-off (K3) only "Too late to change" is
    shown; a class with a pending reschedule request shows that instead of Reschedule.
--}}
@if (! $booking->changeable)
    <span class="text-xs text-muted" data-too-late>Too late to change</span>
@elseif ($booking->rescheduleRequests->contains('status', App\Enums\RescheduleStatus::Pending))
    <span class="text-xs text-warning" data-reschedule-pending>Reschedule requested</span>
    <x-table.action variant="danger" :href="route('member.bookings.cancel', $booking)" data-cancel>Cancel</x-table.action>
@else
    <x-table.action :href="route('member.bookings.reschedule', $booking)" data-reschedule>Reschedule</x-table.action>
    <x-table.action variant="danger" :href="route('member.bookings.cancel', $booking)" data-cancel>Cancel</x-table.action>
@endif
