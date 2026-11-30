{{--
    Booking wizard layout (Figma 04, S3, S4): top bar, three-step indicator, heading, content.
    <x-layouts::wizard :step="2" title="Choose your sessions" subtitle="..." user-name="Aina"> ... </x-layouts::wizard>
--}}
@props(['step', 'title', 'subtitle' => null, 'userName' => null, 'currentPath' => null])

@php
    $steps = ['Select package', 'Choose sessions', 'Payment'];
@endphp

<x-layouts::document :title="$title">
    <x-skip-link />
    <x-wizard-topbar :user-name="$userName" :current="$currentPath" />

    <main id="main" tabindex="-1" class="focus:outline-none mx-auto w-full max-w-250 px-4 py-8 sm:px-6 sm:py-10">
        <x-step-indicator :steps="$steps" :current="$step" />

        <x-page-header :title="$title" :subtitle="$subtitle" class="mt-6" />

        <div class="mt-6 space-y-6">
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</x-layouts::document>
