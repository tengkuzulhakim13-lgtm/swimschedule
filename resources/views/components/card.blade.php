{{--
    White card: <x-card title="Today's classes"> ... </x-card>
    Optional <x-slot:actions> in the header. Use :padded="false" when the body is a table.
--}}
@props(['title' => null, 'padded' => true])

<section {{ $attributes->class('overflow-hidden rounded-card border border-border bg-card') }}>
    @if ($title || isset($actions))
        <header class="flex items-center justify-between gap-4 px-5 py-4">
            @if ($title)
                <h2 class="text-base font-semibold text-ink">{{ $title }}</h2>
            @endif
            @isset($actions)
                <div class="flex items-center gap-3 text-sm font-medium text-primary">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div @class(['px-5 pb-5' => $padded, 'pt-5' => $padded && ! $title && ! isset($actions)])>
        {{ $slot }}
    </div>
</section>
