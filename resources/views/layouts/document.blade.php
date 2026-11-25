{{--
    HTML shell shared by every layout (guest, app, wizard, style guide): head, fonts, Vite assets.
    <x-layouts::document title="Log in" :scripts="['resources/js/extra.js']" class="bg-page"> ... </x-layouts::document>
    Attributes go on <body>.
--}}
@props(['title' => null, 'scripts' => []])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js', ...$scripts])
    </head>
    <body {{ $attributes->class('min-h-screen bg-page font-sans text-ink antialiased') }}>
        {{ $slot }}
    </body>
</html>
