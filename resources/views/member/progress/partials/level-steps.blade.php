{{-- Skill progress: one step per skill level; levels up to the current one are filled, the current one is labelled. --}}
<x-card title="Skill progress" data-level-steps>
    <ol class="flex flex-col gap-4 sm:flex-row">
        @foreach ($progress['levels'] as $level)
            @php($current = $level->id === $progress['level']->id)
            <li class="flex-1" data-step="{{ $level->id }}" @if ($current) aria-current="step" @endif>
                <span @class(['block h-2 rounded-full', 'bg-primary' => $level->id <= $progress['level']->id, 'bg-border' => $level->id > $progress['level']->id])></span>
                <span @class(['mt-2 block text-sm', 'font-semibold text-primary' => $current, 'text-muted' => ! $current])>{{ $level->name }}{{ $current ? ' (current)' : '' }}</span>
            </li>
        @endforeach
    </ol>
    <p class="mt-4 text-sm text-muted" data-latest-remark>Latest remark: {{ $progress['latestRemark'] ?? 'No remarks yet.' }}</p>
</x-card>
