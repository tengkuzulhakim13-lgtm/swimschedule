{{-- One published announcement: title, audience, event date, Active / Inactive (event date passed), Edit and Delete. --}}
@php($active = App\Services\Admin\AnnouncementService::isActive($announcement))
<tr data-announcement="{{ $announcement->id }}">
    <x-table.cell>{{ $announcement->title }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $announcement->audience->label() }}</x-table.cell>
    <x-table.cell muted class="whitespace-nowrap">{{ $announcement->event_date?->format('j M Y') ?? 'None' }}</x-table.cell>
    <x-table.cell><x-badge :status="$active ? 'active' : 'inactive'" :label="$active ? 'Active' : 'Past'" /></x-table.cell>
    <x-table.actions>
        @can('update', $announcement)
            <x-table.action :href="route('admin.announcements.edit', $announcement)">Edit</x-table.action>
        @endcan
        @can('delete', $announcement)
            <x-confirm-action :action="route('admin.announcements.destroy', $announcement)" method="DELETE" label="Delete" :title="'Delete '.$announcement->title.'?'" confirm="Delete announcement">
                It disappears from every user's announcements page. This cannot be undone.
            </x-confirm-action>
        @endcan
    </x-table.actions>
</tr>
