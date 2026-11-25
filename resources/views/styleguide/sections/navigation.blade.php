<x-styleguide.section title="Navigation and page parts" description="x-logo, x-page-header, x-sidebar.item, x-step-indicator and x-calendar.holiday-label. The full x-role-sidebar and x-wizard-topbar are in the page layout previews above.">
    <div class="flex flex-wrap items-center gap-6">
        <x-logo />
        <div class="rounded-card bg-primary px-6 py-4"><x-logo tone="light" size="lg" /></div>
    </div>

    <x-page-header title="Class sessions" subtitle="Create and manage class sessions" class="mt-8">
        <x-slot:actions>
            <x-button variant="secondary">Calendar view</x-button>
            <x-button>+ Create session</x-button>
        </x-slot>
    </x-page-header>

    <div class="mt-8 grid gap-8 md:grid-cols-2">
        <div>
            <h3 class="text-sm font-semibold">Sidebar items</h3>
            <ul class="mt-3 w-60 space-y-1.5 rounded-card border border-border bg-card p-3">
                <x-sidebar.item href="#" active>Dashboard</x-sidebar.item>
                <x-sidebar.item href="#">User management</x-sidebar.item>
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-semibold">Holiday label</h3>
            <x-calendar.holiday-label name="Sample holiday" class="mt-3 inline-block" />
        </div>
    </div>

    <h3 class="mt-8 text-sm font-semibold">Step indicator (steps 1, 2 and 3)</h3>
    <div class="mt-3 space-y-4">
        @foreach ([1, 2, 3] as $step)
            <x-step-indicator :steps="['Select package', 'Choose sessions', 'Payment']" :current="$step" />
        @endforeach
    </div>
</x-styleguide.section>
