{{-- Edit one announcement (F15). --}}
<x-layouts::app title="Edit announcement" :subtitle="$announcement->title" current-path="admin/announcements">
    <x-card title="Announcement" class="max-w-2xl">
        @include('admin.announcements.partials.form', [
            'action' => route('admin.announcements.update', $announcement),
            'method' => 'PUT',
            'submit' => 'Save announcement',
        ])
    </x-card>
</x-layouts::app>
