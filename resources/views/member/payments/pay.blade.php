{{-- Pay by bank transfer (H10, S4 style): the club's bank details, QR and reference, then the proof upload for this own payment. --}}
@php
    $status = $payment->status;
    $canUpload = in_array($status, [App\Enums\PaymentStatus::Unpaid, App\Enums\PaymentStatus::PayLater], true);
@endphp

<x-layouts::app title="Pay by bank transfer" :subtitle="$payment->enrolment->package->name.' for '.$payment->enrolment->swimmer->full_name" current-path="user/payments">
    @if (session('status'))
        <x-banner data-uploaded>{{ session('status') }}</x-banner>
    @endif
    @if (session('error'))
        <x-banner type="error">{{ session('error') }}</x-banner>
    @endif
    @if ($status === App\Enums\PaymentStatus::Unpaid && filled($payment->admin_note))
        <x-banner type="error" data-admin-note>Your last proof was not accepted: {{ $payment->admin_note }} Please upload a new one.</x-banner>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
        <x-card title="Transfer to the club">
            @if (! $setting->exists)
                <x-banner type="warning">The club has not added its bank details yet. Please try again later.</x-banner>
            @else
                <x-bank-transfer-details :setting="$setting" :reference="$payment->reference()" :amount="number_format((float) $payment->amount, 2)" />
                <p class="mt-4 text-xs text-muted">Use the reference <span class="font-semibold">{{ $payment->reference() }}</span> so the club can match your transfer.</p>
            @endif
        </x-card>

        <x-card title="Upload your proof" data-upload-card>
            <div class="mb-4 flex items-center justify-between text-sm">
                <span class="text-muted">Status</span>
                <x-badge :status="$status->badge()" data-status="{{ $status->value }}" />
            </div>

            @if ($canUpload)
                @include('member.payments.partials.proof-form')
            @elseif ($status === App\Enums\PaymentStatus::PendingVerification)
                <p class="text-sm text-ink" data-waiting>Your proof is waiting for the admin's check. You will be told when it is marked paid.</p>
            @else
                <p class="text-sm text-ink" data-paid>This payment is paid. Thank you.</p>
                <x-button variant="secondary" :href="route('member.payments.receipt', $payment)" class="mt-4">View receipt</x-button>
            @endif
        </x-card>
    </div>

    <div class="flex justify-end">
        <x-button variant="secondary" :href="route('member.payments')">Back to Payments</x-button>
    </div>
</x-layouts::app>
