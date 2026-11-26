{{-- Approve and Reject for a pending reschedule request. --}}
@can('decide', $reschedule)
    <form method="POST" action="{{ route('admin.reschedule-requests.approve', $reschedule) }}">
        @csrf
        <x-table.action>Approve</x-table.action>
    </form>
    <x-confirm-action :action="route('admin.reschedule-requests.reject', $reschedule)" label="Reject" title="Reject this reschedule request?" confirm="Reject request">
        {{ $reschedule->booking->swimmer->full_name }} stays on the current class. The member is told in the app and on Telegram.
    </x-confirm-action>
@endcan
