{{-- The uploaded proof (opened only through the protected proof route) and, while it waits, Mark as paid and Reject. --}}
<x-card title="Proof of transfer" data-proof-panel>
    <p class="text-xs text-muted">Uploaded {{ $payment->proof_uploaded_at?->format('D j M Y, H:i') ?? '' }}. Check the bank account for {{ $payment->reference() }} before marking it paid.</p>

    @if ($proofIsImage)
        <a href="{{ route('admin.payments.proof', $payment) }}" target="_blank" rel="noopener" class="mt-3 block">
            <img src="{{ route('admin.payments.proof', $payment) }}" alt="Proof of transfer for {{ $payment->reference() }}" class="w-full rounded-control border border-border">
        </a>
    @else
        <x-button variant="secondary" :href="route('admin.payments.proof', $payment)" target="_blank" rel="noopener" class="mt-3 w-full">Open the proof (PDF)</x-button>
    @endif

    @can('verify', $payment)
        <form method="POST" action="{{ route('admin.payments.mark-paid', $payment) }}" class="mt-4">
            @csrf
            <x-button class="w-full">Mark as paid</x-button>
        </form>

        <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="mt-4 space-y-3 border-t border-border pt-4" novalidate>
            @csrf
            <x-form.textarea name="admin_note" label="Reason for rejecting" rows="2" placeholder="For example: the amount on the receipt is RM 100, not RM 200." hint="The member sees this note." />
            <x-button variant="danger" class="w-full">Reject proof</x-button>
        </form>
    @endcan
</x-card>
