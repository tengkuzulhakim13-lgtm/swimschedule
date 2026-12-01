{{-- Booking step 2 (Figma S3): filters, the available classes with instructor and seats, Select / Remove, Join waitlist for full ones. With $enrolment (H11) it books more classes for that enrolment, with no payment step. --}}
@php
    $count = count($chosenIds);
    $subtitle = $enrolment
        ? 'Book more classes for '.$package->name.' - choose up to '.$limit.' more. '.$count.' of '.$limit.' chosen.'
        : $package->name.' - choose up to '.$limit.' classes now and book the rest later. '.$count.' of '.$limit.' chosen.';
@endphp

<x-layouts::wizard :step="2" :title="$enrolment ? 'Book more classes' : 'Choose your sessions'" :user-name="$member->full_name" :subtitle="$subtitle">
    @include('member.book.partials.session-filters')

    @if ($listed->isEmpty())
        <x-banner type="warning" data-no-instructor data-empty-state>
            No instructor is available for {{ array_filter($filters) ? 'these filters' : $package->skillLevel->name.' classes right now' }}. Please choose another pool, date or time.
        </x-banner>
    @endif

    <div class="rounded-card border border-border bg-card px-5 py-4" data-chosen-count>
        <div class="flex items-baseline justify-between gap-3 text-sm">
            <p class="font-semibold text-ink">{{ $count }} of {{ $limit }} {{ Str::plural('class', $limit) }} chosen</p>
            <p class="text-muted">{{ $count === 0 ? 'Select a class below to add it.' : 'Remove a class to swap it.' }}</p>
        </div>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-border" aria-hidden="true">
            <div class="h-full rounded-full bg-accent" style="width: {{ $limit > 0 ? round($count / $limit * 100) : 0 }}%"></div>
        </div>
    </div>

    <x-card title="Available sessions" :padded="false" data-sessions>
        <x-table :headers="['', 'Date', 'Time', 'Instructor', 'Pool', 'Seats', 'Action']" empty-message="No sessions match these filters.">
            @foreach ($listed as $session)
                @include('member.book.partials.session-row')
            @endforeach
        </x-table>
    </x-card>

    <p class="text-sm text-muted">{{ $enrolment ? 'The last class by date becomes the final test.' : "The last class by date is the swimmer's final test." }}</p>
    <p class="text-sm text-muted" data-waitlist-note>Full class? Join its waitlist. When a seat opens, {{ $swimmer->full_name }} is booked automatically, as long as they have an active {{ $package->skillLevel->name }} package with classes left (for a new package: once this booking is confirmed).</p>

    <div class="flex flex-wrap items-center justify-end gap-3">
        @if ($count === 0)
            <p class="w-full text-right text-sm text-muted sm:w-auto" id="continue-hint">Choose at least one class to continue.</p>
        @endif
        @if ($enrolment)
            <x-button variant="secondary" :href="route('member.schedule')">Back to My schedule</x-button>
            <form method="POST" action="{{ route('member.book.more.store') }}">
                @csrf
                <x-button :disabled="$count === 0" busy-label="Booking…" data-confirm-more>Confirm classes</x-button>
            </form>
        @else
            <x-button variant="secondary" :href="route('member.book.package')">Back</x-button>
            @if ($count > 0)
                <x-button :href="route('member.book.payment')">Continue to payment</x-button>
            @else
                <x-button type="button" disabled aria-describedby="continue-hint" title="Choose at least one class">Continue to payment</x-button>
            @endif
        @endif
    </div>
</x-layouts::wizard>
