{{-- Pass / Not passed on the final test class. Pass is enabled only when nothing blocks it; the reason is shown otherwise. --}}
@if ($booking->enrolment->status === App\Enums\EnrolmentStatus::Active)
    <div class="mt-2 flex items-center gap-2" data-test-buttons>
        <x-button form="test-passed-{{ $booking->id }}" class="px-3! py-1!" :disabled="$row['passBlocker'] !== null" data-pass>Pass</x-button>
        <x-button variant="secondary" form="test-not_passed-{{ $booking->id }}" class="px-3! py-1!" data-not-passed>Not passed</x-button>
    </div>
    @if ($row['passBlocker'])
        <p class="mt-1 max-w-56 text-xs whitespace-normal text-muted" data-pass-blocker>{{ $row['passBlocker'] }}</p>
    @endif
@endif
