{{--
    Split-screen layout for login, sign-up, OTP and reset password (Figma 01 Login, 05 Sign-up).
    <x-layouts::guest title="Log in" heading="Welcome back" subheading="Log in to continue to your dashboard">
        ...form fields...
        <x-slot:footer>New here? <a href="...">Sign up</a></x-slot>
    </x-layouts::guest>
    Optional: brand-heading and brand-text for the blue panel, and :wide="true" for two-column forms.
--}}
@props([
    'title' => null,
    'heading',
    'subheading' => null,
    'brandHeading' => null,
    'brandText' => 'A secure web platform for admins, instructors and swimmers.',
    'wide' => false,
])

<x-layouts::document :title="$title ?? $heading" class="flex flex-col lg:flex-row">
    <x-skip-link />
    <aside class="flex shrink-0 flex-col justify-center gap-4 bg-primary px-6 py-8 sm:px-10 lg:w-4/9 lg:gap-7 lg:px-16">
        <x-logo tone="light" size="lg" />
        @if ($brandHeading)
            <p class="max-w-md text-2xl font-bold text-white sm:text-4xl sm:leading-tight">{{ $brandHeading }}</p>
        @endif
        <p class="max-w-md text-sm text-white/85 sm:text-base">{{ $brandText }}</p>
    </aside>

    <main id="main" tabindex="-1" class="focus:outline-none flex flex-1 items-center justify-center px-4 py-10 sm:px-6">
        <x-card :padded="false" @class(['w-full', 'max-w-140' => $wide, 'max-w-110' => ! $wide])>
            <div class="p-6 sm:p-10">
                <h1 class="text-3xl font-bold text-ink">{{ $heading }}</h1>
                @if ($subheading)
                    <p class="mt-4 text-sm text-muted">{{ $subheading }}</p>
                @endif

                <div class="mt-5">
                    <x-flash class="mb-4" />
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div class="mt-5 text-center text-sm text-muted">{{ $footer }}</div>
                @endisset
            </div>
        </x-card>
    </main>
</x-layouts::document>
