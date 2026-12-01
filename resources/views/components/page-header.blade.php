{{--
    Page title row: <x-page-header title="Dashboard" subtitle="Overview of ..."> <x-slot:actions>...</x-slot> </x-page-header>
--}}
@props(['title', 'subtitle' => null])

<header {{ $attributes->class('flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between') }}>
    <div>
        <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-muted sm:text-base">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>
    @endisset
</header>
