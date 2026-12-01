{{--
    Log out (POST with CSRF, never a GET link).
    <x-logout-button />                    sidebar item with an icon (Figma "Log out"), inside <x-sidebar>'s bottom list
    <x-logout-button variant="topbar" />   small text button for the wizard top bar
    <x-logout-button variant="button" />   secondary button (status pages)
--}}
@props(['variant' => 'sidebar'])

@if ($variant === 'sidebar')<li>@endif
<form method="POST" action="{{ route('logout') }}">
    @csrf
    @if ($variant === 'sidebar')
        <button type="submit" {{ $attributes->class('flex w-full items-center gap-2.5 rounded-control px-3.5 py-2 text-left text-sm text-muted transition-colors hover:bg-page hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary') }}>
            <x-icon name="log-out" class="size-4.5" />
            Log out
        </button>
    @elseif ($variant === 'topbar')
        <button type="submit" {{ $attributes->class('text-sm font-medium text-muted transition-colors hover:text-primary focus-visible:outline-2 focus-visible:outline-primary') }}>Log out</button>
    @else
        <x-button variant="secondary" {{ $attributes->class('w-full') }}>Log out</x-button>
    @endif
</form>
@if ($variant === 'sidebar')</li>@endif
