{{-- Booking step 2 (Figma S3): filters, the available classes with instructor and seats, Select / Remove, Join waitlist for full ones. --}}
@php
    $total = $package->total_classes;
    $count = count($chosenIds);
@endphp

<x-layouts::wizard :step="2" title="Choose your sessions" :user-name="$member->full_name"
    :subtitle="$package->name.' - choose up to '.$total.' classes now and book the rest later. '.$count.' of '.$total.' chosen.'">
    @include('member.book.partials.session-filters')

    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif
    @if (session('error'))
        <x-banner type="error" data-refused>{{ session('error') }}</x-banner>
    @endif
    @if ($listed->isEmpty())
        <x-banner type="warning" data-no-instructor>
            No instructor is available for {{ array_filter($filters) ? 'these filters' : $package->skillLevel->name.' classes right now' }}. Please choose another pool, date or time.
        </x-banner>
    @endif

    <x-card title="Available sessions" :padded="false" data-sessions>
        <x-table :headers="['', 'Date', 'Time', 'Instructor', 'Pool', 'Seats', 'Action']" empty-message="No sessions match these filters.">
            @foreach ($listed as $session)
                @include('member.book.partials.session-row')
            @endforeach
        </x-table>
    </x-card>

    <p class="text-sm text-muted">The last class by date is the swimmer's final test.</p>

    <div class="flex justify-end gap-3">
        <x-button variant="secondary" :href="route('member.book.package')">Back</x-button>
        @if (Route::has('member.book.payment') && $count > 0)
            <x-button :href="route('member.book.payment')">Continue to payment</x-button>
        @else
            <x-button type="button" disabled class="cursor-not-allowed opacity-60" title="{{ $count ? 'Payment opens in the next step' : 'Choose at least one class' }}">Continue to payment</x-button>
        @endif
    </div>
</x-layouts::wizard>
