{{-- One account in the user management table; the actions depend on the status (and the policy). --}}
<tr data-user="{{ $user->username }}">
    <x-table.cell title="Username: {{ $user->username }}">{{ $user->roleProfile()?->full_name ?? $user->username }}</x-table.cell>
    <x-table.cell muted>{{ $user->email }}</x-table.cell>
    <x-table.cell muted>{{ config("navigation.{$user->role->value}.label") }}</x-table.cell>
    <x-table.cell><x-badge :status="$user->status->value" /></x-table.cell>
    <x-table.actions>
        @include('admin.users.partials.actions')
    </x-table.actions>
</tr>
