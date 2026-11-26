{{-- Certification fields: name, issue date and expiry date (after the issue date). Needs $action, $method, $submit, $instructorId and optionally $certification. --}}
<x-card title="Certification" class="max-w-2xl">
    <form method="POST" action="{{ $action }}" class="space-y-4" novalidate>
        @csrf
        @method($method)

        <x-form.input name="name" label="Certification name" :value="$certification?->name" placeholder="For example Lifeguard" required />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="issued_date" label="Issue date" type="date" :value="$certification?->issued_date?->toDateString()" required />
            <x-form.input name="expiry_date" label="Expiry date" type="date" :value="$certification?->expiry_date?->toDateString()" hint="Must be after the issue date." required />
        </div>

        <div class="flex justify-end gap-3">
            <x-button variant="secondary" :href="route('admin.instructors.index', ['instructor' => $instructorId])">Cancel</x-button>
            <x-button>{{ $submit }}</x-button>
        </div>
    </form>
</x-card>
