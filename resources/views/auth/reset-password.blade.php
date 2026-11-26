{{-- Forgot / reset password (Figma 07): request a Telegram code, then set a new password. --}}
<x-layouts::guest
    title="Reset password"
    heading="Reset your password"
    subheading="Enter your email to receive a code on Telegram"
    brand-heading="Forgot your password?"
    brand-text="Verify with a Telegram code, then choose a new password."
>
    @if (session('status'))
        <x-banner class="mb-4">{{ session('status') }}</x-banner>
    @endif

    <form method="POST" action="{{ route('password.code') }}" class="space-y-3" novalidate>
        @csrf
        <x-form.input name="email" label="Email" type="email" :value="$email" placeholder="name@example.com" autocomplete="email" required />
        <x-button variant="secondary" class="w-full">Send code to Telegram</x-button>
    </form>

    <hr class="my-5 border-border">

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4" x-data="passwordRules" novalidate>
        @csrf
        <x-form.input name="code" label="Telegram code" inputmode="numeric" maxlength="6" placeholder="Enter 6-digit code" autocomplete="one-time-code" required />
        <x-form.input name="password" label="New password" type="password" placeholder="Create a new password" autocomplete="new-password" x-model="password" required />
        <x-form.input name="password_confirmation" label="Confirm new password" type="password" placeholder="Re-enter new password" autocomplete="new-password" required />

        <div class="text-xs text-muted">
            <p>At least 8 characters with upper and lower case letters, a number and a symbol.</p>
            <ul class="mt-2 grid gap-1 sm:grid-cols-2" x-cloak x-show="password.length > 0" aria-live="polite">
                <template x-for="rule in rules" :key="rule.label">
                    <li class="flex items-center gap-1.5" :class="rule.met ? 'text-success' : 'text-muted'">
                        <span aria-hidden="true" x-text="rule.met ? '✓' : '•'"></span>
                        <span x-text="rule.label"></span>
                    </li>
                </template>
            </ul>
        </div>

        <x-button class="w-full">Update password</x-button>
    </form>

    <x-slot:footer>
        Remembered it? <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">Back to login</a>
    </x-slot>
</x-layouts::guest>
