{{-- One swimmer card: initials, name, age and level, Edit and Book class. --}}
<x-card class="text-center" data-swimmer="{{ $swimmer->id }}">
    <x-avatar :name="$swimmer->full_name" size="lg" class="mx-auto size-16! text-xl!" />
    <h2 class="mt-3 text-lg font-semibold text-ink">{{ $swimmer->full_name }}</h2>
    <p class="mt-1 text-sm text-muted">Age {{ $swimmer->date_of_birth->age }} - {{ $swimmer->skillLevel->name }}</p>

    <div class="mt-5 grid grid-cols-2 gap-3">
        <x-button variant="secondary" :href="route('member.swimmers.edit', $swimmer).'#swimmer-form'">Edit</x-button>
        @if (Route::has('member.book.package'))
            <x-button :href="route('member.book.package', ['swimmer' => $swimmer->id])">Book class</x-button>
        @endif
    </div>
</x-card>
