{{-- Sign-up (Figma 05). Role is Instructor or User only; the account starts pending and links Telegram next. --}}
<x-layouts::guest
    title="Sign up"
    heading="Create your account"
    subheading="Register to book classes or manage your schedule"
    brand-heading="Join your swimming club online"
    brand-text="Create an account to book classes, track progress and manage your schedule."
    :wide="true"
>
    <form method="POST" action="{{ route('register.store') }}" class="space-y-4" x-data="passwordRules" novalidate>
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="first_name" label="First name" placeholder="Enter first name" autocomplete="given-name" required />
            <x-form.input name="last_name" label="Last name" placeholder="Enter last name" autocomplete="family-name" required />
            <x-form.input name="email" label="Email" type="email" placeholder="name@example.com" autocomplete="email" required />
            <x-form.input name="phone" label="Phone number" type="tel" placeholder="01X-XXXXXXX" autocomplete="tel" required />
        </div>

        <x-form.select name="role" label="Role" :options="$roles" placeholder="Select role: Instructor or User" required />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="password" label="Password" type="password" placeholder="Create a password" autocomplete="new-password" x-model="password" required />
            <x-form.input name="password_confirmation" label="Confirm password" type="password" placeholder="Re-enter password" autocomplete="new-password" required />
        </div>

        <div id="password-rule" class="text-xs text-muted">
            <p>Password needs at least 8 characters with upper and lower case letters, a number and a symbol. You will link Telegram next to verify your account.</p>
            <ul class="mt-2 grid gap-1 sm:grid-cols-2" x-cloak x-show="password.length > 0" aria-live="polite">
                <template x-for="rule in rules" :key="rule.label">
                    <li class="flex items-center gap-1.5" :class="rule.met ? 'text-success' : 'text-muted'">
                        <span aria-hidden="true" x-text="rule.met ? '✓' : '•'"></span>
                        <span x-text="rule.label"></span>
                        <span class="sr-only" x-text="rule.met ? '(done)' : '(not yet)'"></span>
                    </li>
                </template>
            </ul>
        </div>

        <x-button class="w-full">Create account</x-button>
    </form>

    <x-slot:footer>
        Already registered? <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">Log in</a>
    </x-slot>
</x-layouts::guest>
