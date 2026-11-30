{{--
    Signed-in layout (Figma 02 Admin Dashboard): role sidebar, page header, content area.
    <x-layouts::app role="admin" title="Dashboard" subtitle="Overview of ...">
        <x-slot:actions> <x-button>...</x-button> </x-slot>
        ...page content...
    </x-layouts::app>
    "role" picks the sidebar links from config/navigation.php; it defaults to the signed-in user's role.
--}}
@props(['role' => null, 'title', 'subtitle' => null, 'currentPath' => null])

@php
    $role ??= auth()->user()?->role?->value;
    // The role in the browser title keeps titles unique across roles ("Dashboard · Admin", I6).
    $roleLabel = $role ? config("navigation.{$role}.label") : null;
@endphp

<x-layouts::document :title="$roleLabel ? $title.' · '.$roleLabel : $title" class="flex flex-col lg:flex-row">
    <x-skip-link />
    <x-role-sidebar :role="$role" :current="$currentPath" />

    <main id="main" tabindex="-1" class="focus:outline-none min-w-0 flex-1 px-4 py-6 sm:px-8 sm:py-8">
        <x-page-header :title="$title" :subtitle="$subtitle">
            @isset($actions)
                <x-slot:actions>{{ $actions }}</x-slot>
            @endisset
        </x-page-header>

        <div class="mt-6 space-y-6">
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</x-layouts::document>
