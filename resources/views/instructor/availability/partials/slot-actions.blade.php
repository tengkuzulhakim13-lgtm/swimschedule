{{-- Edit and Delete (asks first) for one of the instructor's own slots. --}}
@can('update', $daySlot)
    <x-table.action :href="route('instructor.availability.edit', $daySlot)">Edit</x-table.action>
@endcan
@can('delete', $daySlot)
    <x-confirm-action :action="route('instructor.availability.destroy', $daySlot)" method="DELETE" label="Delete" title="Delete this time slot?" confirm="Delete slot">
        {{ App\Services\Instructor\AvailabilityService::label($daySlot) }} on {{ $daySlot->available_date->format('D j M Y') }}. Classes already scheduled are not changed.
    </x-confirm-action>
@endcan
