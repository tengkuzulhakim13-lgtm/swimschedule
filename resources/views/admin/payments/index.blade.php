{{-- Payments (Figma A6): four numbers, search and status chips, and the payment records. --}}
<x-layouts::app title="Payments" subtitle="Record payments, check proofs of transfer and track outstanding amounts">
    <div class="grid grid-cols-2 gap-3 sm:gap-5 xl:grid-cols-4" data-stats>
        <x-stat-card label="Received this month" :value="'RM '.$stats['received']['amount']" :caption="$stats['received']['count'].' paid '.Str::plural('package', $stats['received']['count'])" />
        <x-stat-card label="Outstanding" :value="'RM '.$stats['outstanding']['amount']" :caption="$stats['outstanding']['count'].' not paid yet'" />
        <x-stat-card label="Pay later" :value="$stats['pay_later']['count']" :caption="'RM '.$stats['pay_later']['amount'].' awaiting payment'" icon="clock" :href="route('admin.payments.index', ['status' => 'pay_later'])" />
        <x-stat-card label="Waiting for check" :value="$stats['waiting']['count']" :caption="'RM '.$stats['waiting']['amount'].' in uploaded proofs'" icon="wallet" :href="route('admin.payments.index', ['status' => 'pending_verification'])" :tone="$stats['waiting']['count'] > 0 ? 'attention' : 'default'" />
    </div>

    <x-filter-bar :keep="['status']">
        <x-search-input placeholder="Search swimmer, member or reference" label="Search payments" :value="$search" />
        @foreach (['' => 'All', 'paid' => 'Paid', 'pending_verification' => 'Waiting for check ('.$stats['waiting']['count'].')', 'unpaid' => 'Unpaid', 'pay_later' => 'Pay later ('.$stats['pay_later']['count'].')'] as $value => $label)
            <x-chip :href="route('admin.payments.index', array_filter(['search' => $search, 'status' => $value]))" :active="($status ?? '') === $value">{{ $label }}</x-chip>
        @endforeach
    </x-filter-bar>

    <x-card title="Payment records" :padded="false">
        <x-table :headers="['Reference', 'Swimmer', 'Package', 'Amount', 'Method', 'Date', 'Status', 'Actions']" :empty-message="$search || $status ? 'No payments match this search.' : 'No payments yet. A payment is created when a user books a package.'">
            @foreach ($payments as $payment)
                @include('admin.payments.partials.row')
            @endforeach
            @if ($search || $status)
                <x-slot:empty><x-button variant="secondary" :href="route('admin.payments.index')">Show all payments</x-button></x-slot>
            @endif
        </x-table>
    </x-card>

    {{ $payments->links() }}
</x-layouts::app>
