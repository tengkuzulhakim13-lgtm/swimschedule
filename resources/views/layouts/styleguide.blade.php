<x-layouts::document title="Style guide" :scripts="['resources/js/styleguide.js']">
    <main class="mx-auto max-w-5xl space-y-10 px-4 py-10 sm:px-6">
        <header>
            <h1 class="text-3xl font-bold">Style guide</h1>
            <p class="mt-1 text-muted">Local only. Every SwimSchedule design token and component, in one place.</p>
        </header>

        {{ $slot }}
    </main>
</x-layouts::document>
