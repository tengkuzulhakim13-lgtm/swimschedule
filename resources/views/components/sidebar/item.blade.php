{{--
    Sidebar link with a dot: <x-sidebar.item href="/admin" :active="true">Dashboard</x-sidebar.item>
    :available="false" shows the item greyed out with "(soon)" and no link (page not built yet).
--}}
@props(['href', 'active' => false, 'available' => true])

<li>
    @if ($available)
        <a
            href="{{ $href }}"
            @if ($active) aria-current="page" @endif
            {{ $attributes->class([
                'flex items-center gap-2.5 rounded-control px-3.5 py-2.5 text-sm transition-colors',
                'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                'bg-primary-soft font-semibold text-primary' => $active,
                'text-muted hover:bg-page hover:text-ink' => ! $active,
            ]) }}
        >
            <span aria-hidden="true" @class(['size-2 shrink-0 rounded-full', 'bg-primary' => $active, 'bg-border' => ! $active])></span>
            <span data-nav-label>{{ $slot }}</span>
        </a>
    @else
        <span aria-disabled="true" {{ $attributes->class('flex cursor-not-allowed items-center gap-2.5 px-3.5 py-2.5 text-sm text-muted/60') }}>
            <span aria-hidden="true" class="size-2 shrink-0 rounded-full bg-border/60"></span>
            <span data-nav-label>{{ $slot }}</span>
            <span class="text-xs">(soon)</span>
        </span>
    @endif
</li>
