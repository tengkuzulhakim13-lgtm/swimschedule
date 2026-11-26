{{-- One certification in the detail panel: name, expiry date, whether it is still valid, Edit and Delete. --}}
<li class="flex items-center justify-between gap-4 py-3" data-certification="{{ $certification->id }}">
    <div class="min-w-0">
        <p class="text-sm font-medium text-ink">{{ $certification->name }}</p>
        <p class="mt-0.5 text-xs text-muted">Expires {{ $certification->expiry_date->format('d M Y') }}</p>
        <x-badge :status="$certification->status()->badge()" :label="ucfirst($certification->status()->label())" class="mt-1.5" />
    </div>

    <div class="flex shrink-0 items-center gap-3">
        @can('update', $certification)
            <x-table.action :href="route('admin.certifications.edit', $certification)">Edit</x-table.action>
        @endcan
        @can('delete', $certification)
            <x-confirm-action :action="route('admin.certifications.destroy', $certification)" method="DELETE" label="Delete" :title="'Delete '.$certification->name.'?'" confirm="Delete certification">
                This removes the certification from {{ $instructor->full_name }}'s profile.
            </x-confirm-action>
        @endcan
    </div>
</li>
