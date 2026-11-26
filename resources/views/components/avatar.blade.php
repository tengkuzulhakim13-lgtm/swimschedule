{{--
    Round avatar with the person's initials (Figma 08): <x-avatar name="Aisha Rahman" size="lg" />
    Sizes: sm (36px), lg (80px).
--}}
@props(['name', 'size' => 'sm'])

@php
    $initials = collect(preg_split('/\s+/', trim((string) $name)))
        ->filter()
        ->take(2)
        ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    $sizes = [
        'sm' => 'size-9 text-sm',
        'lg' => 'size-20 text-2xl',
    ];
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-center justify-center rounded-full bg-primary-soft font-semibold text-primary', $sizes[$size] ?? throw new InvalidArgumentException("Unknown avatar size [{$size}].")]) }} aria-hidden="true">{{ $initials }}</span>
