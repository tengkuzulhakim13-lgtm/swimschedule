{{--
    What a member sees when they pay by bank transfer (Admin10 preview; reused by the Pay now page, H10):
    <x-bank-transfer-details :setting="$setting" reference="SS-000123" amount="150.00" />
    The QR image comes through the signed-in /payment-qr route, never a public file path.
--}}
@props(['setting', 'reference', 'amount' => null])

<div {{ $attributes->class('space-y-4') }} data-bank-details>
    <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div>
            <dt class="text-muted">Account name</dt>
            <dd class="font-medium text-ink">{{ $setting->account_name ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-muted">Bank</dt>
            <dd class="font-medium text-ink">{{ $setting->bank_name ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-muted">Account number</dt>
            <dd class="font-mono text-base font-semibold tracking-wide text-ink">{{ $setting->account_number ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-muted">Payment reference</dt>
            <dd class="font-mono text-base font-semibold text-primary">{{ $reference }}</dd>
        </div>
        @if ($amount !== null)
            <div>
                <dt class="text-muted">Amount</dt>
                <dd class="font-semibold text-ink">RM {{ $amount }}</dd>
            </div>
        @endif
    </dl>

    @if (filled($setting->instructions))
        <p class="text-sm whitespace-pre-line text-muted">{{ $setting->instructions }}</p>
    @endif

    @if ($setting->qr_image_path)
        <img src="{{ route('payment-qr', ['v' => $setting->updated_at?->timestamp]) }}" alt="Payment QR code for {{ $setting->account_name }}" class="mx-auto w-48 rounded-control border border-border bg-card p-2">
    @else
        <p class="rounded-control border border-dashed border-border px-4 py-6 text-center text-xs text-muted">No QR code uploaded.</p>
    @endif
</div>
