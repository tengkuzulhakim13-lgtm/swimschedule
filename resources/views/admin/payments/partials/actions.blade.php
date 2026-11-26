{{-- One link to the payment page; its label says what the admin will do there. --}}
@can('update', $payment)
    <x-table.action :href="route('admin.payments.edit', $payment)">
        {{ match ($payment->status) {
            App\Enums\PaymentStatus::PendingVerification => 'Check proof',
            App\Enums\PaymentStatus::Paid => 'Edit',
            default => 'Record',
        } }}
    </x-table.action>
@endcan
