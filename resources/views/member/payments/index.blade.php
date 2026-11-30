{{-- Payments (Figma S7): own totals and the payment history with Receipt / Pay now / Upload again. --}}
<x-layouts::app title="Payments" subtitle="Payment status and receipts">
    <div class="grid gap-5 sm:grid-cols-3" data-stats>
        <x-stat-card label="Total paid" :value="'RM '.$totals['paid']" :caption="$totals['paidCount'].' '.Str::plural('payment', $totals['paidCount'])" data-stat="paid" />
        <x-stat-card label="Outstanding" :value="'RM '.$totals['outstanding']"
            :caption="$totals['outstandingCount'] ? $totals['outstandingCount'].' '.Str::plural('package', $totals['outstandingCount']).' not paid yet' : 'All payments up to date'" data-stat="outstanding" />
        <x-stat-card label="Pay later" :value="$totals['payLater']" :caption="$totals['payLater'] ? 'RM '.$totals['payLaterSum'].' to pay before the classes' : 'None'" data-stat="pay-later" />
    </div>

    <x-card title="Payment history" :padded="false" data-history>
        <x-table :headers="['Reference', 'Package', 'Swimmer', 'Amount', 'Method', 'Date', 'Status', 'Actions']" empty-message="No payments yet. A payment is added when you book a package.">
            @foreach ($payments as $payment)
                @include('member.payments.partials.row')
            @endforeach
            <x-slot:empty><x-button variant="secondary" :href="route('member.book.package')">Book a class</x-button></x-slot>
        </x-table>
    </x-card>
</x-layouts::app>
