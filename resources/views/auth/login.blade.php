{{-- Login (Figma 01). No role field: the account already has a role. --}}
<x-layouts::guest title="Log in" heading="Welcome back" subheading="Log in to continue to your dashboard">
    @if (session('status'))
        <x-banner class="mb-4">{{ session('status') }}</x-banner>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
        @csrf
        <x-form.input name="login" label="Username or email" placeholder="Enter your username or email" autocomplete="username" autofocus required />
        <div>
            <x-form.input name="password" label="Password" type="password" placeholder="Enter your password" autocomplete="current-password" required />
            <p class="mt-1.5 text-right text-xs"><a href="{{ route('password.request') }}" class="font-medium text-primary hover:underline">Forgot password?</a></p>
        </div>
        <x-button class="w-full">Log in</x-button>
    </form>

    <x-slot:footer>
        New here? <a href="{{ route('register') }}" class="font-semibold text-primary hover:underline">Sign up</a>
    </x-slot>
</x-layouts::guest>
