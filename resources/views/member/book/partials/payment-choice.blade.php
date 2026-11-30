{{-- Payment option (Figma S4): Pay now (bank transfer with proof) or Pay later, as radio cards (no JavaScript). --}}
@php
    $texts = [
        'pay_now' => ['Pay now', "Bank transfer. You will see the club's bank details and QR code and upload your proof."],
        'pay_later' => ['Pay later', 'Pay before your classes. Your booking shows "Pay later" until the payment is recorded.'],
    ];
@endphp

<x-card title="Payment option">
    <fieldset class="space-y-3">
        <legend class="sr-only">Payment option</legend>
        @foreach ($choices as $choice)
            <label class="block cursor-pointer rounded-card border border-border p-4 transition-colors hover:border-primary/60 has-checked:border-primary has-checked:bg-primary-soft has-checked:ring-1 has-checked:ring-primary has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary" data-choice="{{ $choice->value }}">
                <input type="radio" name="payment_choice" value="{{ $choice->value }}" class="sr-only" @checked(old('payment_choice') === $choice->value)>
                <span class="block text-sm font-semibold text-ink">{{ $texts[$choice->value][0] }}</span>
                <span class="mt-1 block text-xs text-muted">{{ $texts[$choice->value][1] }}</span>
            </label>
        @endforeach
    </fieldset>
    <p class="mt-4 text-xs text-muted">One payment covers the whole package. Only the club marks a payment as paid after checking the bank account.</p>
</x-card>
