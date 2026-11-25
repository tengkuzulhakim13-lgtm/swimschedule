{{--
    Left sidebar (Figma 02 Admin Dashboard): logo, role label, navigation items, optional bottom slot.
    <x-sidebar role-label="Admin"> <x-sidebar.item ...> </x-sidebar>
--}}
@props(['roleLabel' => null])

<aside {{ $attributes->class('flex flex-col border-b border-border bg-card px-5 py-6 lg:sticky lg:top-0 lg:h-screen lg:w-60 lg:shrink-0 lg:overflow-y-auto lg:border-r lg:border-b-0 lg:pt-7') }}>
    <a href="{{ url('/') }}" class="px-1.5">
        <x-logo />
    </a>

    @if ($roleLabel)
        <p class="mt-6 text-xs font-semibold tracking-wide text-muted uppercase">{{ $roleLabel }}</p>
    @endif

    <nav aria-label="Main" class="mt-2">
        <ul class="flex flex-wrap gap-1.5 lg:flex-col">
            {{ $slot }}
        </ul>
    </nav>

    @isset($bottom)
        <ul class="mt-4 lg:mt-auto">
            {{ $bottom }}
        </ul>
    @endisset
</aside>
