{{-- Booking confirmation (H5): the payment reference, swimmer, package, the booked classes and what to do about the payment. --}}
@php
    $total = $enrolment->package->total_classes;
    $unpaid = $payment->status === App\Enums\PaymentStatus::Unpaid;
@endphp

<x-layouts::app title="Booking confirmed" subtitle="Your classes are booked. Keep the reference for your payment.">
    <x-banner data-confirmed>{{ $enrolment->swimmer->full_name }} is booked on {{ $classes->count() }} {{ Str::plural('class', $classes->count()) }} of {{ $enrolment->package->name }}.</x-banner>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
        <x-card title="Booked classes" :padded="false">
            <x-table :headers="['Class', 'Date', 'Time', 'Pool']">
                @foreach ($classes as $booking)
                    <tr data-booking="{{ $booking->id }}">
                        <x-table.cell class="whitespace-nowrap">
                            Class {{ $loop->iteration }} of {{ $total }}
                            @if ($loop->last)
                                <span class="ml-1 rounded-full bg-primary-soft px-2 py-0.5 text-xs font-semibold text-primary" data-final-test>Final test</span>
                            @endif
                        </x-table.cell>
                        <x-table.cell muted class="whitespace-nowrap">{{ $booking->classSession->session_date->format('D j M Y') }}</x-table.cell>
                        <x-table.cell muted class="whitespace-nowrap">{{ Carbon\Carbon::parse($booking->classSession->start_time)->format('g:i A') }}</x-table.cell>
                        <x-table.cell muted class="whitespace-nowrap">{{ $booking->classSession->pool->name }}</x-table.cell>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        <x-card title="Payment">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-muted">Reference</dt><dd class="font-semibold text-ink" data-reference>{{ $payment->reference() }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Swimmer</dt><dd class="font-medium text-ink">{{ $enrolment->swimmer->full_name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Package</dt><dd class="text-right font-medium text-ink">{{ $enrolment->package->name }} <span class="block text-xs font-normal text-muted">Difficulty: {{ $enrolment->package->skillLevel->name }}</span></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Amount</dt><dd class="font-bold text-primary">RM {{ number_format((float) $payment->amount, 2) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Status</dt><dd><x-badge :status="$payment->status->badge()" data-payment-status /></dd></div>
            </dl>

            @if ($unpaid)
                <div class="mt-5 space-y-2">
                    @if (Route::has('member.payments.pay'))
                        <x-button :href="route('member.payments.pay', $payment)" class="w-full justify-center">Pay now</x-button>
                    @else
                        <x-button type="button" disabled class="w-full cursor-not-allowed justify-center opacity-60" data-pay-now>Pay now</x-button>
                        <p class="text-xs text-muted">The bank transfer page (bank details, QR code and proof upload) opens here in a coming update. Use the reference {{ $payment->reference() }} when you pay.</p>
                    @endif
                </div>
            @else
                <p class="mt-5 text-xs text-muted">You chose to pay later. The booking shows "Pay later" until the payment is recorded.</p>
            @endif
        </x-card>
    </div>

    <div class="flex justify-end gap-3">
        @if (Route::has('member.schedule'))
            <x-button variant="secondary" :href="route('member.schedule')">My schedule</x-button>
        @endif
        <x-button :href="route('member.dashboard')">Back to dashboard</x-button>
    </div>
</x-layouts::app>
