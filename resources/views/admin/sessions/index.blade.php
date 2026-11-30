{{-- Class sessions (Figma A4): banner area for conflicts and warnings, the sessions table, and the create form. --}}
<x-layouts::app title="Class sessions" subtitle="Create sessions, assign instructors and check conflicts">
    <x-slot:actions>
        <x-button href="#create-session">+ Create session</x-button>
    </x-slot>

    @include('admin.sessions.partials.banners')

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <x-card title="Scheduled sessions" :padded="false">
            <x-table :headers="['Date', 'Class', 'Instructor', 'Pool', 'Booked', 'Status', 'Actions']" empty-message="No sessions from today on. Use the Create session form to add one.">
                @foreach ($sessions as $session)
                    @include('admin.sessions.partials.row', ['holiday' => $holidays[$session->session_date->toDateString()] ?? null])
                @endforeach
            </x-table>
        </x-card>

        @can('create', App\Models\ClassSession::class)
            <x-card title="Create session" id="create-session" class="scroll-mt-6">
                @include('admin.sessions.partials.form', [
                    'action' => route('admin.sessions.store'),
                    'method' => 'POST',
                    'submit' => 'Create session',
                    'session' => null,
                ])
            </x-card>
        @endcan
    </div>

    {{ $sessions->links() }}
</x-layouts::app>
