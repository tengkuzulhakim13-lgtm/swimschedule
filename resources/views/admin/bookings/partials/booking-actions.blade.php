{{-- Edit and Cancel for one booking (only while it is not cancelled). --}}
@can('update', $booking)
    <x-table.action :href="route('admin.bookings.edit', $booking)">Edit</x-table.action>
@endcan
@can('cancel', $booking)
    <x-confirm-action :action="route('admin.bookings.cancel', $booking)" label="Cancel" :title="'Cancel '.$booking->swimmer->full_name.'\'s booking?'" confirm="Cancel booking">
        {{ $booking->classSession->skillLevel->name }} on {{ $booking->classSession->session_date->format('D j M') }} at {{ Carbon\Carbon::parse($booking->classSession->start_time)->format('g:i A') }}.
        The booking stays in the list as cancelled and the member is told in the app and on Telegram.
    </x-confirm-action>
@endcan
