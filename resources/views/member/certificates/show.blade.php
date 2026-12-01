{{-- One certificate (H12): the stored swimmer name, level, package and date with the number; prints on one A4 landscape page (browser print, no PDF library). --}}
<x-layouts::document :title="'Certificate '.$certificate->number()" class="bg-page">
    <main id="main" class="mx-auto max-w-275 space-y-6 px-6 py-8" x-data="printPage">
        <div class="flex items-center justify-between gap-4" data-no-print>
            <x-button variant="secondary" :href="route('member.certificates.index')">Back to Certificates</x-button>
            <x-button type="button" x-on:click="print()" data-print>Print or save as PDF</x-button>
        </div>

        <section class="flex aspect-[297/210] w-full flex-col items-center justify-between rounded-card border-8 border-double border-primary bg-card px-5 py-6 text-center sm:px-12 sm:py-10" data-certificate data-print-landscape>
            <div>
                <x-logo />
                <p class="mt-6 text-sm font-semibold tracking-[0.3em] text-accent-ink uppercase">Certificate of completion</p>
            </div>

            <div class="space-y-4">
                <p class="text-base text-muted">This certifies that</p>
                <h1 class="text-4xl font-bold text-ink sm:text-5xl" data-swimmer-name>{{ $certificate->swimmer_name }}</h1>
                <p class="mx-auto max-w-160 text-base text-muted">
                    passed the final test and completed <span class="font-semibold text-ink" data-package-name>{{ $certificate->package_name }}</span>
                    at the <span class="font-semibold text-ink" data-level>{{ $certificate->level_name }}</span> level.
                </p>
            </div>

            <div class="grid w-full grid-cols-3 items-end gap-6 text-sm">
                <div class="text-left">
                    <p class="text-muted">Date</p>
                    <p class="font-semibold text-ink" data-issued-on>{{ $certificate->issued_on->format('j F Y') }}</p>
                </div>
                <div>
                    <p class="text-muted">Difficulty</p>
                    <p class="font-semibold text-ink">{{ $certificate->level_name }}</p>
                </div>
                <div class="text-right">
                    <p class="text-muted">Certificate number</p>
                    <p class="font-mono font-semibold text-primary" data-number>{{ $certificate->number() }}</p>
                </div>
            </div>
        </section>
    </main>
</x-layouts::document>
