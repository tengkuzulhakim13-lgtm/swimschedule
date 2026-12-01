{{--
    Small Copy button for a value the person types into their banking app: <x-copy-button text="SS-000123" label="reference" />
    :on-dark="true" for use on the blue amount block. Behaviour: resources/js/copy-text.js. Without JavaScript the
    button does nothing and the value stays selectable.
--}}
@props(['text', 'label', 'onDark' => false])

<button
    type="button"
    x-data="copyText(@js($text))"
    x-on:click="copy()"
    {{ $attributes->class([
        'inline-flex shrink-0 items-center gap-1.5 rounded-control px-2 py-1 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2',
        'text-primary hover:bg-primary-soft focus-visible:outline-primary' => ! $onDark,
        'border border-white/50 text-white hover:bg-white/15 focus-visible:outline-white' => $onDark,
    ]) }}
    data-copy
>
    <x-icon name="copy" class="size-3.5" />
    <span aria-live="polite" x-text="state === 'copied' ? 'Copied' : (state === 'failed' ? 'Select and copy' : 'Copy')">Copy</span>
    <span class="sr-only">{{ $label }}</span>
</button>
