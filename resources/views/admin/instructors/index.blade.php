{{-- Instructor management (Figma A2): every instructor with certifications and weekly workload; detail panel on the right. --}}
<x-layouts::app title="Instructor management" subtitle="Profiles, certifications and workload">
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_400px]">
        <x-card title="All instructors" :padded="false">
            <x-table :headers="['Name', 'Status', 'Certifications', 'Workload', 'Actions']" empty-message="No instructors yet.">
                @foreach ($instructors as $instructor)
                    @include('admin.instructors.partials.row', ['summary' => $summaries[$instructor->id]])
                @endforeach
            </x-table>
        </x-card>

        @if ($selected)
            @include('admin.instructors.partials.detail-panel', ['instructor' => $selected])
        @endif
    </div>
</x-layouts::app>
