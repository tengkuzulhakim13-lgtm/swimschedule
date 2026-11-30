{{-- One payment: reference, package, swimmer, amount, method, date, status (with the admin's note after a rejection) and the action. --}}
@php
    $status = $payment->status;
    $rejected = $status === App\Enums\PaymentStatus::Unpaid && filled($payment->admin_note);
    $date = $payment->paid_at ?? $payment->proof_uploaded_at ?? $payment->created_at;
    $canPay = in_array($status, [App\Enums\PaymentStatus::Unpaid, App\Enums\PaymentStatus::PayLater], true);
@endphp

<tr data-payment="{{ $payment->id }}">
    <x-table.cell class="whitespace-nowrap font-mono text-sm">{{ $payment->reference() }}</x-table.cell>
    <x-table.cell class="font-medium">{{ $payment->enrolment->package->name }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $payment->enrolment->swimmer->full_name }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">RM {{ number_format((float) $payment->amount, 2) }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ ['bank_transfer' => 'Bank transfer', 'cash' => 'Cash'][$payment->method] ?? '-' }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $date->format('j M Y') }}</x-table.cell>
    <x-table.cell>
        <x-badge :status="$status->badge()" data-status="{{ $status->value }}" />
        @if ($rejected)
            <span class="mt-1 block max-w-56 text-xs text-danger" data-admin-note>Proof not accepted: {{ $payment->admin_note }}</span>
        @endif
    </x-table.cell>
    <x-table.actions>
        @if ($status === App\Enums\PaymentStatus::Paid)
            <x-table.action :href="route('member.payments.receipt', $payment)" data-receipt>Receipt</x-table.action>
        @elseif ($status === App\Enums\PaymentStatus::PendingVerification)
            <span class="text-xs text-muted">Waiting for the club</span>
        @elseif ($canPay && Route::has('member.payments.pay'))
            <x-table.action :href="route('member.payments.pay', $payment)" data-pay>{{ $rejected ? 'Upload again' : 'Pay now' }}</x-table.action>
        @elseif ($canPay)
            <x-table.action type="button" disabled class="cursor-not-allowed opacity-50" data-pay>{{ $rejected ? 'Upload again' : 'Pay now' }}</x-table.action>
        @endif
    </x-table.actions>
</tr>
