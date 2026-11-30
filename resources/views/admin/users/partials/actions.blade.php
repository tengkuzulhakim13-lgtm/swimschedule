{{-- Row actions for one account. Each action shows only when the policy allows it. --}}
@php
    $name = $user->roleProfile()?->full_name ?? $user->username;
@endphp

@can('review', $user)
    <form method="POST" action="{{ route('admin.users.approve', $user) }}">
        @csrf
        <x-table.action>Approve</x-table.action>
    </form>
    <x-confirm-action :action="route('admin.users.reject', $user)" label="Reject" :title="'Reject '.$name.'?'" confirm="Reject registration">
        {{ $name }} will not be able to use SwimSchedule. They are told through Telegram if it is linked.
    </x-confirm-action>
@endcan

@can('update', $user)
    @unless ($user->status === App\Enums\UserStatus::Pending)
        <x-table.action :href="route('admin.users.edit', $user)">Edit</x-table.action>
    @endunless
@endcan

@can('deactivate', $user)
    <x-confirm-action :action="route('admin.users.deactivate', $user)" label="Deactivate" :title="'Deactivate '.$name.'?'" confirm="Deactivate account">
        {{ $name }} will not be able to log in until you activate the account again.
    </x-confirm-action>
@endcan

@can('activate', $user)
    <form method="POST" action="{{ route('admin.users.activate', $user) }}">
        @csrf
        <x-table.action>Activate</x-table.action>
    </form>
@endcan

@can('delete', $user)
    @unless ($user->status === App\Enums\UserStatus::Pending)
        <x-confirm-action :action="route('admin.users.destroy', $user)" method="DELETE" label="Delete" :title="'Delete '.$name.'?'" confirm="Delete account">
            This removes the account and its profile and cannot be undone. Accounts with classes, bookings or payments cannot be deleted; deactivate them instead.
        </x-confirm-action>
    @endunless
@endcan
