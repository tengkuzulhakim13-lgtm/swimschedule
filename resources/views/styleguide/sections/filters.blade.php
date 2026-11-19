<x-styleguide.section title="Chips and filter bar" description="x-filter-bar (a GET form) with x-search-input and x-chip. The active chip is tinted blue.">
    <x-filter-bar action="#">
        <x-search-input placeholder="Search by name or email" label="Search users" />
        <x-chip href="#" active>All roles</x-chip>
        <x-chip href="#">Instructor</x-chip>
        <x-chip href="#">User</x-chip>
        <x-slot:end>
            <x-chip>Status: All</x-chip>
        </x-slot>
    </x-filter-bar>

    <h3 class="mt-6 font-semibold">Chips used as tabs</h3>
    <div class="mt-3 flex flex-wrap gap-2">
        <x-chip href="#" active>All bookings (64)</x-chip>
        <x-chip href="#">Reschedule requests (2)</x-chip>
        <x-chip href="#">Waitlist (2)</x-chip>
    </div>
</x-styleguide.section>
