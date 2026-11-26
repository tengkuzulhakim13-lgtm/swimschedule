{{--
    Badge for a class session: <x-session-status-badge :session="$session" /> (needs bookings_count).
    Cancelled, Full when the bookings reach the capacity, otherwise Scheduled or Completed (green).
--}}
@props(['session'])

@php
    [$status, $label] = match (true) {
        $session->status === \App\Enums\ClassSessionStatus::Cancelled => ['cancelled', null],
        $session->status === \App\Enums\ClassSessionStatus::Completed => ['confirmed', 'Completed'],
        $session->bookings_count >= $session->capacity => ['full', null],
        default => ['confirmed', 'Scheduled'],
    };
@endphp

<x-badge :status="$status" :label="$label" {{ $attributes }} />
