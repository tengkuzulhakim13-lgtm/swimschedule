{{-- The chosen day's own slots, each with Edit and Delete (G3). --}}
<x-card :title="'Your slots on '.$day->format('D j M')" data-day-slots>
    <ul class="divide-y divide-border">
        @forelse ($daySlots as $daySlot)
            <li class="flex items-center justify-between gap-3 py-3" data-slot="{{ $daySlot->id }}">
                <div>
                    <p class="text-sm font-medium text-ink">{{ App\Services\Instructor\AvailabilityService::label($daySlot) }}</p>
                    <p class="text-xs text-muted">Quota {{ $daySlot->quota }}</p>
                </div>
                <div class="flex items-center gap-3">
                    @includeWhen(Route::has('instructor.availability.edit'), 'instructor.availability.partials.slot-actions')
                </div>
            </li>
        @empty
            <li class="py-3 text-sm text-muted">No slots on this day.</li>
        @endforelse
    </ul>
</x-card>
