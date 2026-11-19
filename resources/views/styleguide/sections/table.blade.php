@php
    $sampleUsers = [
        ['Aisha Rahman', 'aisha.rahman@example.com', 'Instructor', 'active'],
        ['Kumar Raj', 'kumar.raj@example.com', 'User', 'pending'],
        ['Hannah Wong', 'hannah.w@example.com', 'User', 'inactive'],
    ];
@endphp

<x-styleguide.section title="Data table" description="x-table inside x-card, with x-table.cell, x-table.actions and x-table.action. No rows shows the empty state.">
    <x-card title="All users" :padded="false">
        <x-table :headers="['Name', 'Email', 'Role', 'Status', 'Actions']" empty-message="No users yet.">
            @foreach ($sampleUsers as [$name, $email, $role, $status])
                <tr>
                    <x-table.cell>{{ $name }}</x-table.cell>
                    <x-table.cell muted>{{ $email }}</x-table.cell>
                    <x-table.cell muted>{{ $role }}</x-table.cell>
                    <x-table.cell><x-badge :status="$status" /></x-table.cell>
                    <x-table.actions>
                        @if ($status === 'pending')
                            <x-table.action href="#">Approve</x-table.action>
                            <x-table.action href="#" variant="danger">Reject</x-table.action>
                        @else
                            <x-table.action href="#">Edit</x-table.action>
                            <x-table.action href="#" variant="danger">Delete</x-table.action>
                        @endif
                    </x-table.actions>
                </tr>
            @endforeach
        </x-table>
    </x-card>

    <x-card title="Empty table" :padded="false" class="mt-6">
        <x-table :headers="['Swimmer', 'Class', 'Position', 'Status', 'Actions']" empty-message="No one is on the waitlist.">
            @foreach ([] as $row)
                <tr><x-table.cell>{{ $row }}</x-table.cell></tr>
            @endforeach
            <x-slot:empty>
                <x-button href="#" variant="secondary">View class sessions</x-button>
            </x-slot>
        </x-table>
    </x-card>
</x-styleguide.section>
