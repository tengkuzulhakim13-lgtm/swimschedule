{{--
    A class slot as "Thu 26 Nov 16:00": <x-date-time :date="$session->session_date" :time="$session->start_time" />
    The date is a Carbon date; the time is a "HH:MM[:SS]" string.
--}}
@props(['date', 'time' => null])

<time datetime="{{ $date->toDateString() }}{{ $time ? 'T'.substr($time, 0, 5) : '' }}" {{ $attributes->class('whitespace-nowrap') }}>
    {{ $date->format('D j M') }}@if ($time) {{ substr($time, 0, 5) }}@endif
</time>
