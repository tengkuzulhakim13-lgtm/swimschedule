{{-- Request leave (Figma I5): info banner, the new leave request form and the instructor's own leave history. --}}
<x-layouts::app title="Request leave" subtitle="Mark days you are unavailable" current-path="instructor/leave">
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif
    <x-banner>Classes that fall on leave days will be reassigned by the admin.</x-banner>

    <div class="grid items-start gap-6 xl:grid-cols-[420px_minmax(0,1fr)]">
        <x-card title="New leave request">
            <form method="POST" action="{{ route('instructor.leave.store') }}" class="space-y-4" novalidate>
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-form.input name="start_date" label="From date" type="date" :min="today()->toDateString()" required />
                    <x-form.input name="end_date" label="To date" type="date" :min="today()->toDateString()" required />
                </div>
                <x-form.input name="reason" label="Reason" placeholder="Enter reason" maxlength="255" />
                <div class="flex justify-end">
                    <x-button>Submit request</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Leave history" :padded="false">
            <x-table :headers="['Dates', 'Reason', 'Status', 'Actions']" empty-message="No leave requests yet.">
                @foreach ($history as $leave)
                    <tr data-leave="{{ $leave->id }}">
                        <x-table.cell class="whitespace-nowrap">{{ App\Services\Instructor\LeaveService::dates($leave) }}</x-table.cell>
                        <x-table.cell muted>{{ $leave->reason ?? '-' }}</x-table.cell>
                        <x-table.cell><x-badge :status="$leave->status->value" /></x-table.cell>
                        <x-table.actions>
                            @can('cancel', $leave)
                                <x-confirm-action :action="route('instructor.leave.cancel', $leave)" label="Cancel" title="Cancel this leave request?" confirm="Cancel request">
                                    {{ App\Services\Instructor\LeaveService::dates($leave) }}. You can send a new request later.
                                </x-confirm-action>
                            @endcan
                        </x-table.actions>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>
</x-layouts::app>
