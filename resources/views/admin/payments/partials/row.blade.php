{{-- One payment (for a whole package): reference, swimmer and member, package, amount, method, date, status, actions. --}}
<tr data-payment="{{ $payment->id }}">
    <x-table.cell muted class="whitespace-nowrap">{{ $payment->reference() }}</x-table.cell>
    <x-table.cell>
        {{ $payment->enrolment->swimmer->full_name }}
        <span class="block text-xs text-muted">{{ $payment->enrolment->swimmer->member->full_name }}</span>
    </x-table.cell>
    <x-table.cell muted>{{ $payment->enrolment->package->name }}</x-table.cell>
    <x-table.cell class="whitespace-nowrap">RM {{ $payment->amount }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ ['bank_transfer' => 'Bank transfer', 'cash' => 'Cash'][$payment->method] ?? 'Not yet' }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">
        @if ($payment->paid_at)
            {{ $payment->paid_at->format('j M Y') }}
        @elseif ($payment->proof_uploaded_at)
            Proof {{ $payment->proof_uploaded_at->format('j M') }}
        @else
            -
        @endif
    </x-table.cell>
    <x-table.cell><x-badge :status="$payment->status->badge()" /></x-table.cell>
    <x-table.actions>
        @include('admin.payments.partials.actions')
    </x-table.actions>
</tr>
