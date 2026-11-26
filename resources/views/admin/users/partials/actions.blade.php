{{-- Row actions for one account. Each action shows only when the policy allows it. --}}
@can('review', $user)
    <form method="POST" action="{{ route('admin.users.approve', $user) }}">
        @csrf
        <x-table.action>Approve</x-table.action>
    </form>
    <form method="POST" action="{{ route('admin.users.reject', $user) }}">
        @csrf
        <x-table.action variant="danger">Reject</x-table.action>
    </form>
@endcan
