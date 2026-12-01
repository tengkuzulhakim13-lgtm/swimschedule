{{-- Add (or, with $editing, edit) one time slot: date, start and end time, quota. --}}
@php
    $slot = $editing;
@endphp

<x-card :title="$slot ? 'Edit time slot' : 'Add availability'" data-availability-form>
    <p class="-mt-2 mb-4 text-sm font-medium text-primary">{{ $day->format('l, j F Y') }}</p>

    @if ($holidayOnDay)
        <x-banner type="warning" class="mb-4">Public holiday: {{ $holidayOnDay }}. You can still add a slot.</x-banner>
    @endif

    <form method="POST" action="{{ $slot ? route('instructor.availability.update', $slot) : route('instructor.availability.store') }}" class="space-y-4" novalidate>
        @csrf
        @if ($slot)
            @method('PUT')
        @endif

        <x-form.input name="available_date" label="Date" type="date" :value="$day->toDateString()" :min="today()->toDateString()" required />
        <div class="grid grid-cols-2 gap-3">
            <x-form.input name="start_time" label="Start time" type="time" :value="$slot ? substr($slot->start_time, 0, 5) : '16:00'" required />
            <x-form.input name="end_time" label="End time" type="time" :value="$slot ? substr($slot->end_time, 0, 5) : '17:00'" required />
        </div>
        <x-form.input name="quota" label="Quota (swimmers)" type="number" min="1" max="50" :value="$slot?->quota ?? 6" required />

        <x-button class="w-full" busy-label="Saving…">{{ $slot ? 'Save time slot' : 'Save availability' }}</x-button>
        @if ($slot)
            <x-button variant="secondary" :href="route('instructor.availability.index', ['date' => $day->toDateString()])" class="w-full">Cancel</x-button>
        @endif
    </form>
</x-card>
