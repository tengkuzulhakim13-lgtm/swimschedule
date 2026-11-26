{{-- Change password (Figma 08): current password, then a new one by the sign-up rule. --}}
<x-card title="Change password">
    <form method="POST" action="{{ route('profile.password') }}" class="space-y-4" x-data="passwordRules" novalidate>
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="current_password" label="Current password" type="password" placeholder="Enter current password" autocomplete="current-password" required />
            <x-form.input name="password" label="New password" type="password" placeholder="Create a new password" autocomplete="new-password" x-model="password" required />
        </div>

        <x-form.input name="password_confirmation" label="Confirm new password" type="password" placeholder="Re-enter new password" autocomplete="new-password" required />

        <x-password-rules />

        <div class="flex justify-end">
            <x-button>Update password</x-button>
        </div>
    </form>
</x-card>
