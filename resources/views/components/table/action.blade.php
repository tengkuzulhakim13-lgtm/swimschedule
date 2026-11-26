{{--
    Text action in a table row: <x-table.action href="/users/1/edit">Edit</x-table.action>
    variant="danger" for Delete, Cancel, Reject, Remove. Without href it is a button: submit by default
    (put it in a form), or type="button" to open something such as a confirmation dialog.
--}}
@props(['href' => null, 'variant' => 'primary', 'type' => 'submit'])

@php
    $variants = [
        'primary' => 'text-primary',
        'danger' => 'text-danger',
    ];

    $classes = 'text-sm font-medium hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary '
        .($variants[$variant] ?? throw new InvalidArgumentException("Unknown table action variant [{$variant}]."));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
