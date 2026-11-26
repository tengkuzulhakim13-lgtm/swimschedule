{{-- One instructor in the list: status, the most urgent certification state and classes this week. --}}
<tr data-instructor="{{ $instructor->id }}" @if ($selected?->is($instructor)) class="bg-primary-soft/40" @endif>
    <x-table.cell>{{ $instructor->full_name }}</x-table.cell>
    <x-table.cell><x-badge :status="$instructor->status->value" /></x-table.cell>
    <x-table.cell muted>
        @if ($summary === null)
            None
        @else
            <span @class([
                'text-danger' => $summary['status'] === App\Enums\CertificationStatus::Expired,
                'text-warning' => $summary['status'] === App\Enums\CertificationStatus::ExpiringSoon,
            ])>{{ $summary['count'] }} {{ $summary['status']->label() }}</span>
        @endif
    </x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $instructor->classes_this_week }} {{ Str::plural('class', $instructor->classes_this_week) }} / week</x-table.cell>
    <x-table.actions>
        <x-table.action :href="route('admin.instructors.index', ['instructor' => $instructor->id])">View</x-table.action>
        <x-table.action :href="route('admin.users.edit', $instructor->user_id)">Edit</x-table.action>
    </x-table.actions>
</tr>
