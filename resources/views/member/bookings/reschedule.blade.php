{{-- Reschedule a class (H7): the current class, then other classes at the same level to request; the club decides (pending). --}}
@php($pending = $booking->rescheduleRequests->firstWhere('status', App\Enums\RescheduleStatus::Pending))

<x-layouts::app title="Reschedule a class" subtitle="Choose another class. The club confirms the change." current-path="user/schedule">
    @if (session('error'))
        <x-banner type="error" data-refused>{{ session('error') }}</x-banner>
    @endif
    @if ($errors->has('class_session_id'))
        <x-banner type="error">{{ $errors->first('class_session_id') }}</x-banner>
    @endif
    <x-banner>Classes can be rescheduled or cancelled at least one day before the class.</x-banner>
    @if ($pending)
        <x-banner type="warning" data-pending>A request to move this class to {{ $pending->requested_date->format('D j M') }}, {{ Carbon\Carbon::parse($pending->requested_time)->format('g:i A') }} is waiting for the club.</x-banner>
    @endif

    @include('member.bookings.partials.class-summary', ['title' => 'Current class'])

    @if ($sessions->isEmpty())
        <x-banner type="warning" data-no-instructor>No other {{ $booking->classSession->skillLevel->name }} classes are available right now. Please check again later.</x-banner>
    @endif

    <x-card title="Other {{ $booking->classSession->skillLevel->name }} classes" :padded="false" data-options>
        <x-table :headers="['Date', 'Time', 'Instructor', 'Pool', 'Seats', 'Action']" empty-message="No other classes to choose.">
            @foreach ($sessions as $session)
                @php($holiday = $holidays[$session->session_date->toDateString()] ?? null)
                <tr data-option="{{ $session->id }}">
                    <x-table.cell class="whitespace-nowrap font-medium">
                        {{ $session->session_date->format('D j M') }}
                        @if ($holiday)
                            <span class="block text-xs font-normal text-warning" data-holiday>Public holiday: {{ $holiday }}</span>
                        @endif
                    </x-table.cell>
                    <x-table.cell muted class="whitespace-nowrap">{{ Carbon\Carbon::parse($session->start_time)->format('g:i A') }}</x-table.cell>
                    <x-table.cell muted class="whitespace-nowrap">{{ $session->instructor->full_name }}</x-table.cell>
                    <x-table.cell muted class="whitespace-nowrap">{{ $session->pool->name }}</x-table.cell>
                    <x-table.cell muted class="whitespace-nowrap">{{ $session->capacity - $session->booked_count }} left</x-table.cell>
                    <x-table.actions>
                        @unless ($pending)
                            <form method="POST" action="{{ route('member.bookings.reschedule.store', $booking) }}">
                                @csrf
                                <input type="hidden" name="class_session_id" value="{{ $session->id }}">
                                <x-table.action data-request>Request this class</x-table.action>
                            </form>
                        @endunless
                    </x-table.actions>
                </tr>
            @endforeach
        </x-table>
    </x-card>

    <div class="flex justify-end">
        <x-button variant="secondary" :href="route('member.schedule')">Back to My schedule</x-button>
    </div>
</x-layouts::app>
