{{-- Detail panel for the selected instructor (Figma A2): status, bio and only this instructor's certifications. --}}
<x-card data-detail-panel="{{ $instructor->id }}">
    <div class="flex items-start justify-between gap-4">
        <h2 class="text-lg font-semibold text-ink">{{ $instructor->full_name }}</h2>
        <x-badge :status="$instructor->status->value" />
    </div>

    @if (filled($instructor->bio))
        <p class="mt-2 text-sm text-muted">{{ $instructor->bio }}</p>
    @endif

    <h3 class="mt-5 text-sm font-semibold text-ink">Certifications</h3>

    <ul class="mt-2 divide-y divide-border">
        @forelse ($instructor->certifications as $certification)
            @include('admin.instructors.partials.certification-item')
        @empty
            <li class="py-3 text-sm text-muted" data-empty-state>No certifications yet.</li>
        @endforelse
    </ul>

    @can('create', App\Models\Certification::class)
        <x-button variant="secondary" :href="route('admin.certifications.create', $instructor)" class="mt-4 w-full">Add certification</x-button>
    @endcan
</x-card>
