<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Style guide · {{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/styleguide.js'])
    </head>
    <body class="min-h-screen bg-page font-sans text-ink antialiased">
        <main class="mx-auto max-w-5xl space-y-10 px-4 py-10 sm:px-6">
            <header>
                <h1 class="text-3xl font-bold">Style guide</h1>
                <p class="mt-1 text-muted">Local only. Every SwimSchedule design token and component, in one place.</p>
            </header>

            {{ $slot }}
        </main>
    </body>
</html>
