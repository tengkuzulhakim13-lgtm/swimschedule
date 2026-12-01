{{--
    Sidebar link with an icon: <x-sidebar.item href="/admin" :active="true" icon="home">Dashboard</x-sidebar.item>
    The current page has a tinted background, bold text and a bar on its left edge.
    :available="false" shows the item without a link and a "Coming soon" tag (page not built yet).
--}}
@props(['href', 'active' => false, 'available' => true, 'icon' => null])

<li>
    @if ($available)
        <a
            href="{{ $href }}"
            @if ($active) aria-current="page" @endif
            {{ $attributes->class([
                'relative flex items-center gap-2.5 rounded-control px-3.5 py-2 text-sm transition-colors',
                'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                'bg-primary-soft font-semibold text-primary before:absolute before:inset-y-1.5 before:left-0 before:w-1 before:rounded-full before:bg-primary' => $active,
                'text-muted hover:bg-page hover:text-ink' => ! $active,
            ]) }}
        >
            @if ($icon)
                <x-icon :name="$icon" class="size-4.5" />
            @else
                <span aria-hidden="true" @class(['size-2 shrink-0 rounded-full', 'bg-primary' => $active, 'bg-border' => ! $active])></span>
            @endif
            <span data-nav-label>{{ $slot }}</span>
        </a>
    @else
        <span aria-disabled="true" {{ $attributes->class('flex cursor-not-allowed items-center gap-2.5 px-3.5 py-2 text-sm text-muted') }}>
            @if ($icon)
                <x-icon :name="$icon" class="size-4.5" />
            @endif
            <span data-nav-label>{{ $slot }}</span>
            <span class="ml-auto rounded-full bg-page px-2 py-0.5 text-xs font-medium">Coming soon</span>
        </span>
    @endif
</li>
