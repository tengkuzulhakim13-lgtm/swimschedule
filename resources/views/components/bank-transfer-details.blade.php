{{--
    What a member sees when they pay by bank transfer (Admin10 preview; reused by the Pay now page, H10):
    <x-bank-transfer-details :setting="$setting" reference="SS-000123" amount="150.00" />
    With an amount, the amount and reference sit in a large block at the top with Copy buttons; the account
    number has one too. The QR image comes through the signed-in /payment-qr route, never a public file path.
--}}
@props(['setting', 'reference', 'amount' => null])

<div {{ $attributes->class('space-y-4') }} data-bank-details>
    @if ($amount !== null)
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-card bg-primary px-5 py-4 text-white" data-amount-block>
            <div>
                <p class="text-sm text-primary-soft">Amount</p>
                <p class="text-3xl font-bold">RM {{ $amount }}</p>
            </div>
            <div class="text-right">
                <p class="text-sm text-primary-soft">Payment reference</p>
                <div class="flex items-center justify-end gap-2">
                    <p class="font-mono text-xl font-semibold">{{ $reference }}</p>
                    <x-copy-button :text="$reference" label="payment reference" :on-dark="true" />
                </div>
            </div>
        </div>
    @endif

    <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div>
            <dt class="text-muted">Account name</dt>
            <dd class="font-medium text-ink">{{ $setting->account_name ?: 'Not set yet' }}</dd>
        </div>
        <div>
            <dt class="text-muted">Bank</dt>
            <dd class="font-medium text-ink">{{ $setting->bank_name ?: 'Not set yet' }}</dd>
        </div>
        <div>
            <dt class="text-muted">Account number</dt>
            <dd class="flex items-center gap-2">
                <span class="font-mono text-base font-semibold tracking-wide text-ink">{{ $setting->account_number ?: 'Not set yet' }}</span>
                @if ($setting->account_number)
                    <x-copy-button :text="$setting->account_number" label="account number" />
                @endif
            </dd>
        </div>
        @if ($amount === null)
            <div>
                <dt class="text-muted">Payment reference</dt>
                <dd class="font-mono text-base font-semibold text-primary">{{ $reference }}</dd>
            </div>
        @endif
    </dl>

    @if (filled($setting->instructions))
        <p class="text-sm whitespace-pre-line text-muted">{{ $setting->instructions }}</p>
    @endif

    @if ($setting->qr_image_path)
        <img src="{{ route('payment-qr', ['v' => $setting->updated_at?->timestamp]) }}" alt="Payment QR code for {{ $setting->account_name }}" class="mx-auto w-48 rounded-control border border-border bg-card p-2">
    @else
        <p class="rounded-control border border-dashed border-border px-4 py-6 text-center text-sm text-muted">No QR code uploaded.</p>
    @endif
</div>
