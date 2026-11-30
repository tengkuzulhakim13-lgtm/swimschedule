<x-styleguide.section title="Cards, stat cards and banners" description="x-card, x-stat-card, x-banner (info, success, warning, error; success is used by x-flash).">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Active instructors" value="12" caption="+2 this month" />
        <x-stat-card label="Classes today" value="8" caption="5 confirmed" />
        <x-stat-card label="Bookings this week" value="64" caption="+12% vs last week" />
        <x-stat-card label="Pending payments" value="7" caption="RM 1,050 outstanding" />
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <x-card title="Plain card">
            <p class="text-sm text-muted">White background, 12px corners, light border. Used for every panel.</p>
        </x-card>
        <x-card title="Card with a header action">
            <x-slot:actions><a href="#">View all</a></x-slot>
            <p class="text-sm text-muted">The action sits on the right of the title, like "View all" on the dashboard.</p>
        </x-card>
    </div>

    <div class="mt-6 space-y-3">
        <x-banner>Classes on public holidays are cancelled automatically.</x-banner>
        <x-banner type="success">The booking was saved.</x-banner>
        <x-banner type="warning">2 new registrations are waiting for approval</x-banner>
        <x-banner type="error">Conflict detected: Pool A is already booked on 28 Oct, 4:00 PM</x-banner>
    </div>
</x-styleguide.section>
