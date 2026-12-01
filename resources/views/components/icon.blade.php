{{--
    Small line icon (24 px grid, drawn for SwimSchedule; no icon package): <x-icon name="calendar" class="size-5" />
    Decorative by default (aria-hidden). Colour follows the text colour (stroke="currentColor").
--}}
@props(['name'])

@php
    $paths = [
        'home' => 'M4 11l8-7 8 7M6 9.5V20h12V9.5M10 20v-5h4v5',
        'users' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5M16 4.3a3.5 3.5 0 0 1 0 6.4M18 14.8c1.9.7 3.1 2.4 3.5 5.2',
        'badge' => 'M4 6h16v13H4zM9 6V4h6v2M9 13a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM6.5 17c.4-1.6 1.3-2.4 2.5-2.4s2.1.8 2.5 2.4M14 11h3M14 14h3',
        'sliders' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 5v4M9 15v4',
        'calendar' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
        'calendar-clock' => 'M20 11V6H4v14h7M4 10h16M8 3v4M16 3v4M17 21a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM17 15.5V17l1 1',
        'calendar-plus' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4M12 13v5M9.5 15.5h5',
        'calendar-star' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4M12 12.5l1.2 2.3 2.5.4-1.8 1.8.4 2.5-2.3-1.2-2.3 1.2.4-2.5-1.8-1.8 2.5-.4z',
        'clipboard' => 'M8 4h8v3H8zM8 5.5H5V21h14V5.5h-3M8 11h8M8 15h5',
        'list-check' => 'M10 6h10M10 12h10M10 18h10M3.5 6l1.5 1.5L7.5 5M3.5 12l1.5 1.5 2.5-2.5M3.5 18l1.5 1.5 2.5-2.5',
        'wallet' => 'M4 7h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4zM4 7V6a2 2 0 0 1 2-2h10v3M15 13.5h2',
        'bank' => 'M3 9.5L12 4l9 5.5M4 20h16M6 10v7M10 10v7M14 10v7M18 10v7',
        'megaphone' => 'M4 10v4h3l8 4V6L7 10zM7 14l1.5 5h2.5l-1-4.5M18 9.5a3 3 0 0 1 0 5',
        'chart' => 'M4 20h16M7 16v-5M12 16V7M17 16v-8',
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4.5 20.5c.8-4 3.7-6 7.5-6s6.7 2 7.5 6',
        'log-out' => 'M10 4H5v16h5M14 8l4 4-4 4M18 12H9',
        'plane' => 'M3 13.5l18-7.5-4.5 14-5-5.5-3.5 4V14zM11.5 14.5L21 6',
        'bell' => 'M6 16V11a6 6 0 1 1 12 0v5l1.5 2h-15zM10 20.5h4',
        'swimmer' => 'M14.5 7a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM3 13.5l4.5-3.5 4 2.5 3-3 3 3M2.5 18c1.6 0 1.6-1.2 3.2-1.2s1.6 1.2 3.2 1.2 1.6-1.2 3.2-1.2 1.6 1.2 3.2 1.2 1.6-1.2 3.2-1.2 1.6 1.2 2 1.2',
        'trending-up' => 'M3 17l6-6 4 4 8-8M15 7h6v6',
        'award' => 'M12 14a5 5 0 1 0 0-10 5 5 0 0 0 0 10zM8.5 12.5L7 21l5-2.5 5 2.5-1.5-8.5',
        'inbox' => 'M4 13l2.5-8h11L20 13v6H4zM4 13h4.5l1 2.5h5l1-2.5H20',
        'copy' => 'M9 9h11v11H9zM5 15H4V4h11v1',
        'check' => 'M5 12.5l4.5 4.5L19 7.5',
        'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7.5V12l3 2',
        'upload' => 'M12 15V4M7.5 8.5L12 4l4.5 4.5M4 15v5h16v-5',
        'alert' => 'M12 4l9 16H3zM12 10v4.5M12 17.5v.5',
    ];

    $path = $paths[$name] ?? throw new InvalidArgumentException("Unknown icon [{$name}].");
@endphp

<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" {{ $attributes->class('size-5 shrink-0') }}>
    <path d="{{ $path }}" />
</svg>
