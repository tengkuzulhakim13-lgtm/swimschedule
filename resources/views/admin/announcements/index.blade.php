{{-- Announcements (Figma A8): create form on the left, the published list with Edit and Delete on the right. --}}
<x-layouts::app title="Announcements" subtitle="Publish announcements for everyone, instructors or users">
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[400px_minmax(0,1fr)]">
        <x-card title="Create announcement">
            @include('admin.announcements.partials.form', [
                'action' => route('admin.announcements.store'),
                'method' => 'POST',
                'submit' => 'Publish',
                'announcement' => null,
            ])
        </x-card>

        <x-card title="Published announcements" :padded="false">
            <x-table :headers="['Title', 'Audience', 'Event date', 'Status', 'Actions']" empty-message="Nothing published yet.">
                @foreach ($announcements as $announcement)
                    @include('admin.announcements.partials.row')
                @endforeach
            </x-table>
        </x-card>
    </div>
</x-layouts::app>
