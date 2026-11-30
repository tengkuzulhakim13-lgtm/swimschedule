{{-- Proof of transfer upload: JPG, PNG or PDF up to 2 MB (checked again on the server by the file's real content). --}}
<form method="POST" action="{{ route('member.payments.proof', $payment) }}" enctype="multipart/form-data" class="space-y-4" novalidate data-proof-form>
    @csrf
    <x-form.input name="proof" label="Proof of transfer" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
        hint="A screenshot or PDF of your bank transfer. JPG, PNG or PDF, up to 2 MB." required />
    <x-button class="w-full">Upload proof</x-button>
    <p class="text-xs text-muted">After you upload, the payment shows Pending until the club checks its bank account and marks it paid.</p>
</form>
