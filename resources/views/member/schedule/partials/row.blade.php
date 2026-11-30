{{-- One booked class: date and time, swimmer, level with "Class N of M" and the Final test tag, instructor, pool, status, actions. --}}
@php
    $session = $booking->classSession;
    $cancelled = $tab === 'cancelled';
    $status = match (true) {
        $cancelled => App\Enums\BadgeStatus::Cancelled,
        $booking->attendance_status !== null => App\Enums\BadgeStatus::from($booking->attendance_status->value),
        default => App\Enums\BadgeStatus::from($booking->status->value),
    };
@endphp

<tr data-booking="{{ $booking->id }}">
    <x-table.cell class="whitespace-nowrap font-medium">
        {{ $session->session_date->format('D j M') }} {{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }}
        @if ($printable)
            <span class="block text-xs font-normal text-muted">{{ $session->session_date->format('Y') }}</span>
        @endif
    </x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $booking->swimmer->full_name }}</x-table.cell>
    <x-table.cell muted>
        {{ $session->skillLevel->name }}
        @if ($booking->class_number)
            <span class="block text-xs" data-class-number>Class {{ $booking->class_number }} of {{ $booking->enrolment->package->total_classes }}
                @if ($booking->is_final_test)
                    <span class="ml-1 rounded-full bg-primary-soft px-2 py-0.5 font-semibold text-primary" data-final-test>Final test</span>
                @endif
            </span>
        @endif
    </x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $session->instructor->full_name }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $session->pool->name }}</x-table.cell>
    <x-table.cell><x-badge :status="$status" /></x-table.cell>
    @if (! $printable && $tab === 'upcoming')
        <x-table.actions>@include('member.schedule.partials.actions')</x-table.actions>
    @endif
</tr>
