{{--
    The password rule and its live checklist (sign-up, profile). Place it inside an element with
    x-data="passwordRules" whose password input has x-model="password".
    <x-password-rules>Optional extra sentence.</x-password-rules>
--}}
<div {{ $attributes->merge(['id' => 'password-rule'])->class('text-xs text-muted') }}>
    <p>Password needs at least 8 characters with upper and lower case letters, a number and a symbol. {{ $slot }}</p>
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
