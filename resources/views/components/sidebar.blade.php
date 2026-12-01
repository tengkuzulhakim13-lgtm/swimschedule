{{--
    Left sidebar (Figma 02 Admin Dashboard): logo, role label, navigation items, optional bottom slot.
    <x-sidebar role-label="Admin"> <x-sidebar.item ...> </x-sidebar>
    On phones and tablets (below lg) it is a top bar with a Menu button that opens the links (I5); Escape closes it.
--}}
@props(['roleLabel' => null])

<aside
    x-data="{ menu: false }"
    x-on:keydown.escape="menu = false"
    {{ $attributes->class('flex flex-col border-b border-border bg-card px-4 py-3 lg:sticky lg:top-0 lg:h-screen lg:w-60 lg:shrink-0 lg:overflow-y-auto lg:border-r lg:border-b-0 lg:px-5 lg:pt-7 lg:pb-6') }}
>
    <div class="flex items-center justify-between gap-3">
        <a href="{{ url('/') }}" class="rounded-control px-1.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
            <x-logo />
        </a>

        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-control border border-border px-3 py-2 text-sm font-medium text-ink hover:bg-page focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary lg:hidden"
            aria-controls="sidebar-menu"
            aria-expanded="false"
            x-bind:aria-expanded="menu.toString()"
            x-on:click="menu = ! menu"
            data-menu-button
        >
            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" class="size-4">
                <path x-show="! menu" d="M3 5h14M3 10h14M3 15h14" stroke-linecap="round" />
                <path x-show="menu" x-cloak d="M5 5l10 10M15 5L5 15" stroke-linecap="round" />
            </svg>
            <span x-text="menu ? 'Close' : 'Menu'">Menu</span>
        </button>
    </div>

    <div id="sidebar-menu" class="hidden flex-col pb-2 lg:flex lg:flex-1 lg:pb-0" x-bind:class="menu && 'max-lg:flex'" data-sidebar-menu>
        @if ($roleLabel)
            <p class="mt-4 text-xs font-semibold tracking-wide text-muted uppercase lg:mt-6">{{ $roleLabel }}</p>
        @endif

        <nav aria-label="Main" class="mt-3">
            <ul class="flex flex-col gap-0.5">
                {{ $slot }}
            </ul>
        </nav>

        @isset($bottom)
            <nav aria-label="Account" class="mt-4 border-t border-border pt-3 lg:mt-auto">
                <ul class="flex flex-col gap-0.5">
                    {{ $bottom }}
                </ul>
            </nav>
        @endisset
    </div>
</aside>
