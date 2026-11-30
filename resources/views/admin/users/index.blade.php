{{-- User management (Figma A1): instructor and member accounts; the admin account is never listed. --}}
<x-layouts::app title="User management" subtitle="Approve, edit and remove users">
    @if ($pendingCount > 0)
        <x-banner type="warning" data-pending-banner>
            {{ $pendingCount }} new {{ Str::plural('registration', $pendingCount) }} {{ $pendingCount === 1 ? 'is' : 'are' }} waiting for approval
        </x-banner>
    @endif

    <x-filter-bar :keep="['role']">
        <x-search-input placeholder="Search by name, email or username" label="Search users" :value="$search" />
        <x-chip :href="route('admin.users.index', array_filter(['search' => $search]))" :active="$role === null">All roles</x-chip>
        <x-chip :href="route('admin.users.index', array_filter(['search' => $search, 'role' => 'instructor']))" :active="$role === 'instructor'">Instructor</x-chip>
        <x-chip :href="route('admin.users.index', array_filter(['search' => $search, 'role' => 'member']))" :active="$role === 'member'">User</x-chip>
    </x-filter-bar>

    <x-card title="All users" :padded="false">
        <x-table :headers="['Name', 'Email', 'Role', 'Status', 'Actions']" :empty-message="$search || $role ? 'No users match this search.' : 'No users yet. Instructors and users appear here after they sign up.'">
            @foreach ($users as $user)
                @include('admin.users.partials.row')
            @endforeach
            @if ($search || $role)
                <x-slot:empty><x-button variant="secondary" :href="route('admin.users.index')">Show all users</x-button></x-slot>
            @endif
        </x-table>
    </x-card>

    {{ $users->links() }}
</x-layouts::app>
