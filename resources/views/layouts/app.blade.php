{{--
    Signed-in layout (Figma 02 Admin Dashboard): left sidebar, page header, content area.
    <x-layouts::app title="Dashboard" subtitle="Overview of ...">
        <x-slot:nav> <x-sidebar.item ...> </x-slot>
        <x-slot:actions> <x-button>...</x-button> </x-slot>
        ...page content...
    </x-layouts::app>
--}}
@props(['title', 'subtitle' => null, 'roleLabel' => null])

<x-layouts::document :title="$title" class="flex flex-col lg:flex-row">
    <x-sidebar :role-label="$roleLabel">
        {{ $nav ?? '' }}
    </x-sidebar>

    <main class="min-w-0 flex-1 px-4 py-6 sm:px-8 sm:py-8">
        <x-page-header :title="$title" :subtitle="$subtitle">
            @isset($actions)
                <x-slot:actions>{{ $actions }}</x-slot>
            @endisset
        </x-page-header>

        <div class="mt-6 space-y-6">
            {{ $slot }}
        </div>
    </main>
</x-layouts::document>
