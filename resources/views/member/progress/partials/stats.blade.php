{{-- Stat cards: current level (next level), attendance rate (Present of marked), classes attended (Present, all packages). --}}
@php
    ['present' => $present, 'marked' => $marked, 'nextLevel' => $next] = $progress;
@endphp

<div class="grid gap-5 sm:grid-cols-3" data-stats>
    <x-stat-card label="Current level" :value="$progress['level']->name" :caption="$next ? 'Next level: '.$next->name : 'Top level'" data-stat="level" />
    <x-stat-card label="Attendance rate" :value="$marked ? round($present / $marked * 100).'%' : 'None yet'"
        :caption="$marked ? 'Present in '.$present.' of '.$marked.' '.Str::plural('class', $marked) : 'No classes marked yet'" data-stat="rate" />
    <x-stat-card label="Classes attended" :value="$present" caption="Present, in all packages" data-stat="attended" />
</div>
