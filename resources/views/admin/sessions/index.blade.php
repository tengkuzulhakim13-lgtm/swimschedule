{{-- Class sessions (Figma A4): banner area for conflicts and warnings, the sessions table, and (F10) the create form. --}}
<x-layouts::app title="Class sessions" subtitle="Create sessions, assign instructors and check conflicts">
    @include('admin.sessions.partials.banners')

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <x-card title="Scheduled sessions" :padded="false">
            <x-table :headers="['Date', 'Class', 'Instructor', 'Pool', 'Booked', 'Status', 'Actions']" empty-message="No sessions from today on.">
                @foreach ($sessions as $session)
                    @include('admin.sessions.partials.row', ['holiday' => $holidays[$session->session_date->toDateString()] ?? null])
                @endforeach
            </x-table>
        </x-card>
    </div>

    {{ $sessions->links() }}
</x-layouts::app>
