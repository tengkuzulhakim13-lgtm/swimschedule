{{-- Booking step 3 (Figma S4): the booking summary and Pay now or Pay later, then Confirm booking. --}}
<x-layouts::wizard :step="3" title="Payment" subtitle="Review your booking and choose how to pay" :user-name="$member->full_name">
    @if (session('error'))
        <x-banner type="error" data-refused>{{ session('error') }}</x-banner>
    @endif
    @if ($errors->has('payment_choice'))
        <x-banner type="error" data-choice-error>{{ $errors->first('payment_choice') }}</x-banner>
    @endif

    <form method="POST" action="{{ route('member.book.payment.store') }}" class="space-y-6" novalidate>
        @csrf

        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
            @include('member.book.partials.summary')
            @include('member.book.partials.payment-choice')
        </div>

        <div class="flex justify-end gap-3">
            <x-button variant="secondary" :href="route('member.book.sessions')">Back</x-button>
            <x-button data-confirm>Confirm booking</x-button>
        </div>
    </form>
</x-layouts::wizard>
