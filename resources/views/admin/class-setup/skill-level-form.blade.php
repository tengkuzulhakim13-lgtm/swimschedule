{{-- Add or edit a skill level (F8). --}}
@php($editing = $skillLevel->exists)
<x-layouts::app :title="$editing ? 'Edit skill level' : 'Add skill level'" subtitle="Class setup" current-path="admin/class-setup">
    <x-card title="Skill level" class="max-w-2xl">
        <form method="POST" action="{{ $editing ? route('admin.skill-levels.update', $skillLevel) : route('admin.skill-levels.store') }}" class="space-y-4" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <x-form.input name="name" label="Name" :value="$skillLevel->name" placeholder="For example Beginner" required />
            <x-form.input name="description" label="Description" :value="$skillLevel->description" placeholder="What swimmers learn at this level" />

            @include('admin.class-setup.partials.form-buttons', ['submit' => $editing ? 'Save skill level' : 'Add skill level'])
        </form>
    </x-card>
</x-layouts::app>
