{{--
    Friendly error page body (I2), shared by resources/views/errors/*.blade.php:
    <x-error-page :code="404" title="Page not found">The page ... </x-error-page>
    Signed-in people get the app layout with a link to their dashboard; everyone else the guest layout with a
    link to login. Never shows the exception message, internal paths or ids. On a 500 it does not load the
    user from the database (the database may be the reason for the error): it only uses a user already loaded.
--}}
@props(['code', 'title'])

@php
    try {
        $signedIn = $code === 500 ? auth()->hasUser() : auth()->check();
    } catch (\Throwable) {
        $signedIn = false;
    }
@endphp

@if ($signedIn)
    <x-layouts::app :title="$title" :subtitle="'Error '.$code">
        <x-card data-error-page="{{ $code }}">
            <p class="text-sm text-ink">{{ $slot }}</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <x-button :href="route('dashboard')">Back to dashboard</x-button>
            </div>
        </x-card>
    </x-layouts::app>
@else
    <x-layouts::guest :title="$title" :heading="$title" :subheading="'Error '.$code">
        <div data-error-page="{{ $code }}">
            <p class="text-sm text-ink">{{ $slot }}</p>
            <div class="mt-6">
                <x-button :href="route('login')" class="w-full justify-center">Go to login</x-button>
            </div>
        </div>
    </x-layouts::guest>
@endif
