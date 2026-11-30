{{-- Progress and attendance (Figma S6): swimmer chips, stat cards, level steps, package progress, attendance history. --}}
<x-layouts::app title="Progress and attendance" subtitle="Track skill level and class attendance">
    @if ($swimmer === null)
        <x-banner type="warning" data-empty-state>Add a swimmer to your account first. <a href="{{ route('member.swimmers.index') }}" class="font-semibold underline">Go to My swimmers</a></x-banner>
    @else
        <nav class="flex flex-wrap gap-2" aria-label="Swimmers" data-swimmer-chips>
            @foreach ($swimmers as $own)
                <x-chip :href="route('member.progress', ['swimmer' => $own->id])" :active="$own->id === $swimmer->id" data-chip="{{ $own->id }}">{{ $own->full_name }}</x-chip>
            @endforeach
        </nav>

        <div data-progress="{{ $swimmer->id }}" class="space-y-6">
            @include('member.progress.partials.stats')
            @include('member.progress.partials.level-steps')
            @include('member.progress.partials.packages')
            @include('member.progress.partials.history')
        </div>
    @endif
</x-layouts::app>
