{{-- Local-only preview of the app layout (B11) and role sidebar (B12). Query: ?role=admin|instructor|member&page=<path> --}}
@php
    $roles = array_keys(config('navigation'));
    $role = in_array(request('role'), $roles, true) ? request('role') : 'admin';
    $page = (string) request('page', config("navigation.{$role}.items.0.path"));
    $classes = [
        ['08:00 - 09:00', 'Learn to Swim (Beginner)', 'Aisha Rahman', 'Pool A', '5 / 6', 'confirmed'],
        ['09:30 - 10:30', 'Personal Coaching', 'Daniel Lim', 'Pool B', '1 / 1', 'confirmed'],
        ['11:00 - 12:00', 'Learn to Swim (Intermediate)', 'Siti Nurhaliza', 'Pool A', '6 / 6', 'full'],
        ['14:00 - 15:00', 'Competitive Training', 'Kumar Raj', 'Pool A', '4 / 8', 'pending'],
    ];
@endphp

<x-layouts::app :role="$role" :current-path="$page" title="Dashboard" subtitle="Overview of classes, bookings and payments">
    <x-slot:actions>
        @foreach ($roles as $option)
            <x-chip :href="route('styleguide.app', ['role' => $option])" :active="$option === $role">{{ ucfirst($option) }}</x-chip>
        @endforeach
        <x-button variant="secondary" href="#">Export report</x-button>
        <x-button href="#">+ New class</x-button>
    </x-slot>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Active instructors" value="12" caption="+2 this month" />
        <x-stat-card label="Classes today" value="8" caption="5 confirmed" />
        <x-stat-card label="Bookings this week" value="64" caption="+12% vs last week" />
        <x-stat-card label="Pending payments" value="7" caption="RM 1,050 outstanding" />
    </div>

    <x-card title="Today's classes" :padded="false">
        <x-slot:actions><a href="#">View all</a></x-slot>
        <x-table :headers="['Time', 'Class', 'Instructor', 'Pool', 'Booked', 'Status']" empty-message="No classes today.">
            @foreach ($classes as [$time, $class, $instructor, $pool, $booked, $status])
                <tr>
                    <x-table.cell muted>{{ $time }}</x-table.cell>
                    <x-table.cell>{{ $class }}</x-table.cell>
                    <x-table.cell muted>{{ $instructor }}</x-table.cell>
                    <x-table.cell muted>{{ $pool }}</x-table.cell>
                    <x-table.cell muted>{{ $booked }}</x-table.cell>
                    <x-table.cell><x-badge :status="$status" /></x-table.cell>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</x-layouts::app>
