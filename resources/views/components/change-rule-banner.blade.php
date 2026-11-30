{{-- The reschedule and cancel notice rule (K3), with the hours from config('swimschedule.change_notice_hours'). --}}
<x-banner {{ $attributes }} data-one-day-rule>Classes can be rescheduled or cancelled up to {{ config('swimschedule.change_notice_hours') }} hours before they start.</x-banner>
