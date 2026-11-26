{{-- Add or edit a package (F8): name, fee in ringgit, number of classes (locked once enrolled) and difficulty. --}}
@php($editing = $package->exists)
<x-layouts::app :title="$editing ? 'Edit package' : 'Add package'" subtitle="Class setup" current-path="admin/class-setup">
    <x-card title="Package" class="max-w-2xl">
        <form method="POST" action="{{ $editing ? route('admin.packages.update', $package) : route('admin.packages.store') }}" class="space-y-4" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <x-form.input name="name" label="Name" :value="$package->name" placeholder="For example Learn to Swim (Beginner)" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="fee" label="Fee (RM)" type="number" min="0" step="0.01" :value="$package->fee" hint="The fee for the whole package." required />
                <x-form.input
                    name="total_classes"
                    label="Number of classes"
                    type="number"
                    min="1"
                    :value="$package->total_classes"
                    :hint="$classCountLocked ? 'Locked: this package already has enrolments.' : 'Usually 10. The last class is the final test.'"
                    :readonly="$classCountLocked"
                    class="read-only:bg-page read-only:text-muted"
                    required
                />
            </div>

            <x-form.select name="skill_level_id" label="Difficulty" :options="$skillLevels" :selected="$package->skill_level_id" placeholder="Select a skill level" required />

            @include('admin.class-setup.partials.form-buttons', ['submit' => $editing ? 'Save package' : 'Add package'])
        </form>
    </x-card>
</x-layouts::app>
