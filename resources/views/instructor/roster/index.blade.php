{{-- Class roster and attendance (Figma I4): chips for own sessions, then the booked swimmers of the chosen one. --}}
<x-layouts::app
    title="Class roster and attendance"
    :subtitle="$session ? $session->skillLevel->name.' - '.$session->session_date->format('D j M').', '.Carbon\Carbon::parse($session->start_time)->format('g:i A').' - '.$session->pool->name : 'No classes yet'"
    current-path="instructor/roster"
>

    <nav aria-label="Your classes" class="flex flex-wrap gap-3" data-session-chips>
        @foreach ($choices as $choice)
            <x-chip :href="route('instructor.roster', ['session' => $choice->id])" :active="$session?->is($choice)">
                {{ $choice->session_date->format('D j M') }} {{ Carbon\Carbon::parse($choice->start_time)->format('g A') }} - {{ $choice->skillLevel->name }}
            </x-chip>
        @endforeach
    </nav>

    @if ($session)
        @include('instructor.roster.partials.swimmers')
    @else
        <x-card>
            <x-empty-state message="You have no classes yet. The admin assigns classes; setting your availability helps.">
                <x-button variant="secondary" :href="route('instructor.availability.index')">Set availability</x-button>
            </x-empty-state>
        </x-card>
    @endif
</x-layouts::app>
