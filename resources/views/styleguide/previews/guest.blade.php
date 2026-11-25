{{-- Local-only preview of the guest layout with sample login fields (B10). The real login page comes in Phase D. --}}
<x-layouts::guest title="Guest layout preview" heading="Welcome back" subheading="Log in to continue to your dashboard">
    <form method="GET" action="{{ route('styleguide.guest') }}" class="space-y-4">
        <x-form.input name="login" label="Username or email" placeholder="Enter your username" />
        <x-form.input name="password" label="Password" type="password" placeholder="Enter your password" />
        <x-button class="w-full">Log in</x-button>
    </form>

    <x-slot:footer>
        New here? <a href="{{ route('styleguide') }}" class="font-semibold text-primary hover:underline">Sign up</a>
    </x-slot>
</x-layouts::guest>
