{{--
    SwimSchedule logo (round "S" mark + name).
    <x-logo /> dark text for the sidebar; <x-logo tone="light" size="lg" /> on the blue brand panel.
--}}
@props(['tone' => 'dark', 'size' => 'sm'])

@php
    $sizes = [
        'sm' => ['mark' => 'size-8 text-base', 'name' => 'text-lg', 'gap' => 'gap-2.5'],
        'lg' => ['mark' => 'size-11 text-xl', 'name' => 'text-2xl', 'gap' => 'gap-3'],
    ];
    $tones = [
        'dark' => ['mark' => 'bg-primary text-white', 'name' => 'text-ink'],
        'light' => ['mark' => 'bg-card text-primary', 'name' => 'text-white'],
    ];

    $sizing = $sizes[$size] ?? throw new InvalidArgumentException("Unknown logo size [{$size}].");
    $colours = $tones[$tone] ?? throw new InvalidArgumentException("Unknown logo tone [{$tone}].");
@endphp

<span {{ $attributes->class(['inline-flex items-center', $sizing['gap']]) }}>
    <span aria-hidden="true" @class(['inline-flex shrink-0 items-center justify-center rounded-full font-bold', $sizing['mark'], $colours['mark']])>S</span>
    <span @class(['font-bold', $sizing['name'], $colours['name']])>{{ config('app.name') }}</span>
</span>
