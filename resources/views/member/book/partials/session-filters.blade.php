{{--
    Step 2 filters (Figma S3 chips): the swimmer (changing it re-runs step 1 with the same package,
    which checks the swimmer is the member's own and empties the chosen classes), then pool, date and time.
--}}
<div class="flex flex-wrap items-end gap-x-6 gap-y-4 rounded-card border border-border bg-card px-5 py-4" data-filters>
    @if ($enrolment)
        <div class="text-sm">
            <p class="font-medium text-ink">Swimmer</p>
            <p class="mt-2 py-2 text-ink">{{ $swimmer->full_name }}</p>
        </div>
    @else
        <form method="POST" action="{{ route('member.book.package.store') }}" class="flex items-end gap-2">
            @csrf
            <input type="hidden" name="package_id" value="{{ $package->id }}">
            <x-form.select name="swimmer_id" label="Swimmer" :options="$swimmers" :selected="$swimmer->id" class="py-2!" />
            <x-button variant="secondary" class="py-2!">Change</x-button>
        </form>
    @endif

    <form method="GET" action="{{ route('member.book.sessions') }}" class="flex flex-wrap items-end gap-2">
        <x-form.select name="pool" label="Location" :options="$pools" :selected="$filters['pool']" placeholder="Any pool" class="py-2!" />
        <x-form.input name="date" label="Date" type="date" :value="$filters['date']" :min="today()->toDateString()" class="py-2!" />
        <x-form.select name="time" label="Time" :options="$times" :selected="$filters['time']" placeholder="Any time" class="py-2!" />
        <x-button variant="secondary" class="py-2!">Apply</x-button>
        @if (array_filter($filters))
            <a href="{{ route('member.book.sessions') }}" class="py-2 text-sm font-medium text-primary hover:underline">Clear</a>
        @endif
    </form>
</div>
