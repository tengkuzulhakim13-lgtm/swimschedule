{{-- Record or edit the payment: amount, method, status and the date it was received (for paid). --}}
<x-card title="Record payment">
    <dl class="mb-5 grid gap-3 text-sm sm:grid-cols-3">
        <div>
            <dt class="text-muted">Member</dt>
            <dd class="font-medium text-ink">{{ $payment->enrolment->swimmer->member->full_name }}</dd>
        </div>
        <div>
            <dt class="text-muted">Package fee</dt>
            <dd class="font-medium text-ink">RM {{ $payment->enrolment->package->fee }}</dd>
        </div>
        <div>
            <dt class="text-muted">Status now</dt>
            <dd><x-badge :status="$payment->status->badge()" /></dd>
        </div>
    </dl>

    @if ($payment->admin_note)
        <x-banner type="warning" class="mb-4">Last rejection note: {{ $payment->admin_note }}</x-banner>
    @endif

    <form method="POST" action="{{ route('admin.payments.update', $payment) }}" class="space-y-4" novalidate>
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="amount" label="Amount (RM)" type="number" min="0" step="0.01" :value="$payment->amount" required />
            <x-form.select name="method" label="Method" :options="App\Http\Requests\Admin\RecordPaymentRequest::METHODS" :selected="$payment->method" placeholder="Not paid yet" />
            <x-form.select
                name="status"
                label="Status"
                :options="collect($statuses)->mapWithKeys(fn ($value) => [$value => App\Enums\PaymentStatus::from($value)->badge()->label()])->all()"
                :selected="$payment->status->value"
                hint="Paid tells the member. A waiting proof is better checked on the right."
                required
            />
            <x-form.input name="paid_on" label="Date received" type="date" :value="$payment->paid_at?->toDateString()" hint="Needed when the status is Paid." />
        </div>

        <div class="flex justify-end gap-3">
            <x-button variant="secondary" :href="route('admin.payments.index')">Back</x-button>
            <x-button busy-label="Saving…">Save payment</x-button>
        </div>
    </form>
</x-card>
