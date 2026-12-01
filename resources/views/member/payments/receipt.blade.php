{{-- Receipt for one paid payment (H9): printable with the print-only stylesheet (Print or Save as PDF). --}}
@php($enrolment = $payment->enrolment)

<x-layouts::document :title="'Receipt '.$payment->reference()" class="bg-card">
    <main id="main" class="mx-auto max-w-200 space-y-6 px-6 py-8" x-data="printPage" data-receipt>
        <div class="flex items-center justify-between gap-4" data-no-print>
            <x-button variant="secondary" :href="route('member.payments')">Back to Payments</x-button>
            <x-button type="button" x-on:click="print()">Print or save as PDF</x-button>
        </div>

        <header class="flex items-end justify-between gap-4 border-b border-border pb-4">
            <div>
                <x-logo />
                <h1 class="mt-4 text-2xl font-bold text-ink">Payment receipt</h1>
            </div>
            <x-badge status="paid" />
        </header>

        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="text-muted">Reference</dt><dd class="font-mono font-semibold text-ink">{{ $payment->reference() }}</dd></div>
            <div><dt class="text-muted">Paid on</dt><dd class="font-medium text-ink">{{ $payment->paid_at?->format('j M Y') ?? 'Not yet' }}</dd></div>
            <div><dt class="text-muted">Account holder</dt><dd class="font-medium text-ink">{{ $enrolment->swimmer->member->full_name }}</dd></div>
            <div><dt class="text-muted">Swimmer</dt><dd class="font-medium text-ink">{{ $enrolment->swimmer->full_name }}</dd></div>
            <div><dt class="text-muted">Package</dt><dd class="font-medium text-ink">{{ $enrolment->package->name }} ({{ $enrolment->package->total_classes }} classes)</dd></div>
            <div><dt class="text-muted">Method</dt><dd class="font-medium text-ink">{{ ['bank_transfer' => 'Bank transfer', 'cash' => 'Cash'][$payment->method] ?? 'Not yet' }}</dd></div>
        </dl>

        <div class="flex items-center justify-between rounded-card border border-border px-5 py-4">
            <span class="font-semibold text-ink">Amount paid</span>
            <span class="text-2xl font-bold text-primary" data-amount>RM {{ number_format((float) $payment->amount, 2) }}</span>
        </div>

        <p class="text-xs text-muted">One payment covers the whole package. Issued by SwimSchedule on {{ now()->format('j M Y') }}.</p>
    </main>
</x-layouts::document>
