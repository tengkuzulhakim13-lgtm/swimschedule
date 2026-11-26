{{--
    Status badge: <x-badge status="pay_later" /> or <x-badge :status="App\Enums\BadgeStatus::Paid" />
    Optional label="..." replaces the text but keeps the status colour.
--}}
@props(['status', 'label' => null])

@php
    $status = $status instanceof \App\Enums\BadgeStatus ? $status : \App\Enums\BadgeStatus::from($status);
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap', $status->tone()->classes()]) }}>
    {{ $label ?? $status->label() }}
</span>
