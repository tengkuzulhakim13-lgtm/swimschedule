{{-- Payment details (Admin10): the bank details form on the left, a preview of the member's Pay now details on the right. --}}
<x-layouts::app title="Payment details" subtitle="The bank account and QR code members see when they pay by bank transfer">
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <x-card title="Bank transfer details">
            <form method="POST" action="{{ route('admin.payment-settings.update') }}" enctype="multipart/form-data" class="space-y-4" novalidate>
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.input name="account_name" label="Account name" :value="$setting->account_name" required />
                    <x-form.input name="bank_name" label="Bank" :value="$setting->bank_name" required />
                </div>
                <x-form.input name="account_number" label="Account number" :value="$setting->account_number" inputmode="numeric" hint="6 to 30 digits; spaces and dashes are allowed." required />
                <x-form.textarea name="instructions" label="Instructions (optional)" :value="$setting->instructions" rows="3" hint="Shown under the details, for example: use the payment reference as the transfer reference." />
                <x-form.input name="qr_image" label="QR code image" type="file" accept="image/png,image/jpeg" :hint="$setting->qr_image_path ? 'A QR code is saved. Choose a file only to replace it (JPG or PNG, at most 2 MB).' : 'JPG or PNG, at most 2 MB.'" />

                <div class="flex justify-end">
                    <x-button>Save payment details</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="What members see" data-preview>
            <p class="mb-4 text-xs text-muted">Preview with an example reference. Each payment has its own reference (SS- and six digits).</p>
            <x-bank-transfer-details :setting="$setting" reference="SS-000123" amount="150.00" />
        </x-card>
    </div>
</x-layouts::app>
