{{-- The class being changed (H7): swimmer, date and time, level with "Class N of M", instructor and pool. --}}
@php($session = $booking->classSession)

<x-card :title="$title" data-class-summary>
    <dl class="grid gap-4 text-sm sm:grid-cols-3">
        <div><dt class="text-muted">Swimmer</dt><dd class="mt-1 font-medium text-ink">{{ $booking->swimmer->full_name }}</dd></div>
        <div><dt class="text-muted">Date and time</dt><dd class="mt-1 font-medium text-ink">{{ $session->session_date->format('D j M Y') }}, {{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }}</dd></div>
        <div>
            <dt class="text-muted">Class</dt>
            <dd class="mt-1 font-medium text-ink">{{ $session->skillLevel->name }}@if ($classNumber), class {{ $classNumber }} of {{ $booking->enrolment->package->total_classes }}@endif</dd>
        </div>
        <div><dt class="text-muted">Instructor</dt><dd class="mt-1 font-medium text-ink">{{ $session->instructor->full_name }}</dd></div>
        <div><dt class="text-muted">Pool</dt><dd class="mt-1 font-medium text-ink">{{ $session->pool->name }}</dd></div>
        <div><dt class="text-muted">Package</dt><dd class="mt-1 font-medium text-ink">{{ $booking->enrolment->package->name }}</dd></div>
    </dl>
</x-card>
