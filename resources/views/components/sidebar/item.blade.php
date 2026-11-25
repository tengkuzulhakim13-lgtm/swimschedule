{{-- Sidebar link with a dot: <x-sidebar.item href="/admin" :active="true">Dashboard</x-sidebar.item> --}}
@props(['href', 'active' => false])

<li>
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
        {{ $slot }}
    </a>
</li>
