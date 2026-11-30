{{-- Reschedule and Cancel for an upcoming class (H7 pages; shown disabled until those routes exist). --}}
@if (Route::has('member.bookings.reschedule'))
    <x-table.action :href="route('member.bookings.reschedule', $booking)" data-reschedule>Reschedule</x-table.action>
@else
    <x-table.action type="button" disabled class="cursor-not-allowed opacity-50" data-reschedule>Reschedule</x-table.action>
@endif
@if (Route::has('member.bookings.cancel'))
    <x-table.action variant="danger" :href="route('member.bookings.cancel', $booking)" data-cancel>Cancel</x-table.action>
@else
    <x-table.action variant="danger" type="button" disabled class="cursor-not-allowed opacity-50" data-cancel>Cancel</x-table.action>
@endif
