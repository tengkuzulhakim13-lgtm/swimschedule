{{-- One payment (F14): its details and the record form; a waiting proof with Mark as paid and Reject. --}}
<x-layouts::app :title="'Payment '.$payment->reference()" :subtitle="$payment->enrolment->swimmer->full_name.' · '.$payment->enrolment->package->name" current-path="admin/payments">
    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        @include('admin.payments.partials.record-form')

        @if ($payment->proof_path)
            @include('admin.payments.partials.proof-panel')
        @endif
    </div>
</x-layouts::app>
