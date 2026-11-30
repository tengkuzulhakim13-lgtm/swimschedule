{{-- My swimmers (Figma S2): one card per own swimmer, then the add (or, with $editing, edit) form. --}}
<x-layouts::app title="My swimmers" subtitle="Manage swimmer profiles on your account">
    <x-slot:actions>
        <x-button :href="route('member.swimmers.index').'#swimmer-form'">+ Add swimmer</x-button>
    </x-slot>

    @if ($swimmers->isEmpty())
        <x-card>
            <x-empty-state message="No swimmers yet. Add your first swimmer below (a child, or yourself if you swim).">
                <x-button variant="secondary" href="#swimmer-form">Add swimmer</x-button>
            </x-empty-state>
        </x-card>
    @else
        <div class="grid gap-5 md:grid-cols-2" data-swimmers>
            @foreach ($swimmers as $swimmer)
                @include('member.swimmers.partials.card')
            @endforeach
        </div>
    @endif

    @include('member.swimmers.partials.form')
</x-layouts::app>
