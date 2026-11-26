{{-- Add or edit a pool (F8). --}}
@php($editing = $pool->exists)
<x-layouts::app :title="$editing ? 'Edit pool' : 'Add pool'" subtitle="Class setup" current-path="admin/class-setup">
    <x-card title="Pool" class="max-w-2xl">
        <form method="POST" action="{{ $editing ? route('admin.pools.update', $pool) : route('admin.pools.store') }}" class="space-y-4" novalidate>
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="name" label="Name" :value="$pool->name" placeholder="For example Pool A" required />
                <x-form.input name="lane_count" label="Lanes" type="number" min="1" max="50" :value="$pool->lane_count" required />
            </div>

            @include('admin.class-setup.partials.form-buttons', ['submit' => $editing ? 'Save pool' : 'Add pool'])
        </form>
    </x-card>
</x-layouts::app>
