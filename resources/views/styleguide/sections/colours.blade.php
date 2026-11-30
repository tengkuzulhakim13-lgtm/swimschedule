@php
    // Full class names are written out so Tailwind can find them.
    $colours = [
        ['Primary', 'primary', 'bg-primary'],
        ['Accent (bars, graphics)', 'accent', 'bg-accent'],
        ['Accent text', 'accent-ink', 'bg-accent-ink'],
        ['Text (ink)', 'ink', 'bg-ink'],
        ['Muted text', 'muted', 'bg-muted'],
        ['Page background', 'page', 'bg-page'],
        ['Card background', 'card', 'bg-card'],
        ['Border (cards, tables)', 'border', 'bg-border'],
        ['Field border', 'field', 'bg-field'],
        ['Success', 'success', 'bg-success'],
        ['Warning', 'warning', 'bg-warning'],
        ['Danger', 'danger', 'bg-danger'],
    ];

    $tints = [
        ['Primary tint', 'primary-soft', 'bg-primary-soft'],
        ['Accent tint', 'accent-soft', 'bg-accent-soft'],
        ['Success tint', 'success-soft', 'bg-success-soft'],
        ['Warning tint', 'warning-soft', 'bg-warning-soft'],
        ['Danger tint', 'danger-soft', 'bg-danger-soft'],
    ];
@endphp

<x-styleguide.section title="Colours" description="Design document section 8. The value under each swatch is read from the rendered page.">
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($colours as [$name, $token, $swatch])
            <x-styleguide.swatch :name="$name" :token="$token" :swatch="$swatch" />
        @endforeach
    </div>

    <h3 class="mt-8 font-semibold">Light tints (badge and banner backgrounds)</h3>
    <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($tints as [$name, $token, $swatch])
            <x-styleguide.swatch :name="$name" :token="$token" :swatch="$swatch" />
        @endforeach
    </div>
</x-styleguide.section>
