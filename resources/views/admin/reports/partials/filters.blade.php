{{-- Filter chips: the month (previous, this, next) and the skill level; each keeps the other filter. --}}
<nav aria-label="Report filters" class="flex flex-wrap items-center gap-3" data-filters>
    @foreach ($months as $chip)
        <x-chip :href="route('admin.reports', array_filter(['month' => $chip->format('Y-m'), 'level' => $level]))" :active="$chip->equalTo($month)">
            {{ $chip->format('M Y') }}
        </x-chip>
    @endforeach

    <span class="mx-1 h-6 w-px bg-border" aria-hidden="true"></span>

    <x-chip :href="route('admin.reports', ['month' => $month->format('Y-m')])" :active="$level === null">All levels</x-chip>
    @foreach ($levels as $id => $name)
        <x-chip :href="route('admin.reports', ['month' => $month->format('Y-m'), 'level' => $id])" :active="$level === $id">{{ $name }}</x-chip>
    @endforeach
</nav>
