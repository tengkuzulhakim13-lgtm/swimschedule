{{-- Print view of My schedule (Download): the same table without actions; opens the browser print dialog (print or Save as PDF). --}}
@php
    $titles = ['upcoming' => 'Upcoming classes', 'past' => 'Past classes', 'cancelled' => 'Cancelled classes'];
@endphp

<x-layouts::document :title="'My schedule - '.$titles[$tab]" class="bg-card">
    <main id="main" class="mx-auto max-w-250 space-y-6 px-6 py-8" x-data="printPage(true)" data-print-view>
        <div class="flex items-center justify-between gap-4" data-no-print>
            <x-button variant="secondary" :href="route('member.schedule', ['tab' => $tab])">Back to My schedule</x-button>
            <x-button type="button" x-on:click="print()">Print or save as PDF</x-button>
        </div>

        <header class="flex items-end justify-between gap-4 border-b border-border pb-4">
            <div>
                <x-logo />
                <h1 class="mt-4 text-2xl font-bold text-ink">My schedule: {{ $titles[$tab] }}</h1>
                <p class="mt-1 text-sm text-muted">{{ $member->full_name }}</p>
            </div>
            <p class="text-sm text-muted">Printed {{ now()->format('j M Y, g:i A') }}</p>
        </header>

        <section class="overflow-hidden rounded-card border border-border">
            @include('member.schedule.partials.table', ['printable' => true])
        </section>

        <p class="text-xs text-muted">Classes can be rescheduled or cancelled up to {{ config('swimschedule.change_notice_hours') }} hours before they start.</p>
    </main>
</x-layouts::document>
