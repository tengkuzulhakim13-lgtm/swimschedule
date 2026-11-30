{{-- One package as a radio card: name, price for the whole course, number of classes and difficulty. --}}
@php($checked = (string) old('package_id', $packageId) === (string) $package->id)

<label class="group flex cursor-pointer flex-col rounded-card border border-border bg-card p-6 transition-colors hover:border-primary/60 has-checked:border-primary has-checked:ring-1 has-checked:ring-primary has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary" data-package="{{ $package->id }}">
    <input type="radio" name="package_id" value="{{ $package->id }}" class="sr-only" @checked($checked)>

    <span class="flex items-start justify-between gap-3">
        <span class="text-lg font-semibold text-ink">{{ $package->name }}</span>
        <span class="hidden shrink-0 rounded-full bg-primary-soft px-2 py-0.5 text-xs font-semibold text-primary group-has-checked:inline-block">Selected</span>
    </span>

    <span class="mt-3 flex items-baseline gap-2">
        <span class="text-3xl font-bold text-primary">RM {{ number_format((float) $package->fee, 2) }}</span>
        <span class="text-sm text-muted">/ {{ $package->total_classes }} classes</span>
    </span>

    <ul class="mt-4 flex-1 list-inside list-disc space-y-1.5 text-sm text-muted marker:text-border">
        <li data-classes>{{ $package->total_classes }} classes, one payment</li>
        <li data-difficulty>Difficulty: {{ $package->skillLevel->name }}</li>
        <li>Last class: the final test</li>
    </ul>

    <span class="mt-5 block rounded-control border border-border py-2.5 text-center text-sm font-semibold text-primary group-has-checked:border-primary group-has-checked:bg-primary group-has-checked:text-white">
        <span class="group-has-checked:hidden">Select package</span>
        <span class="hidden group-has-checked:inline">Selected</span>
    </span>
</label>
