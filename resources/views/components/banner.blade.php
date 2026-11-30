{{--
    Message banner: <x-banner type="warning">2 new registrations are waiting for approval</x-banner>
    Types: info (default), success, warning, error. Errors are announced to screen readers immediately.
--}}
@props(['type' => 'info'])

@php
    $types = [
        'info' => 'bg-primary-soft text-primary',
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'error' => 'bg-danger-soft text-danger',
    ];

    $classes = $types[$type] ?? throw new InvalidArgumentException("Unknown banner type [{$type}].");
@endphp

<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->class(['rounded-card px-4 py-3 text-sm', $classes]) }}>
    {{ $slot }}
</div>
