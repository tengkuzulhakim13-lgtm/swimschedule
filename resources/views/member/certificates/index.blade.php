{{-- Certificates (H12): the member's own swimmers' certificates, newest first, each opening the printable certificate. --}}
<x-layouts::app title="Certificates" subtitle="Certificates your swimmers earned by passing the final test">
    @if ($certificates->isEmpty())
        <x-card>
            <x-empty-state message="No certificates yet. A certificate is issued when a swimmer passes the final test of a package.">
                <x-button variant="secondary" :href="route('member.progress')">View progress</x-button>
            </x-empty-state>
        </x-card>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3" data-certificates>
            @foreach ($certificates as $certificate)
                <x-card data-certificate="{{ $certificate->id }}">
                    <p class="font-mono text-xs text-muted">{{ $certificate->number() }}</p>
                    <p class="mt-2 text-lg font-semibold text-ink">{{ $certificate->swimmer_name }}</p>
                    <p class="text-sm text-muted">{{ $certificate->package_name }} - {{ $certificate->level_name }}</p>
                    <p class="mt-1 text-sm text-muted">Issued {{ $certificate->issued_on->format('j M Y') }}</p>
                    <x-button variant="secondary" :href="route('member.certificates.show', $certificate)" class="mt-4">View and print</x-button>
                </x-card>
            @endforeach
        </div>
    @endif
</x-layouts::app>
