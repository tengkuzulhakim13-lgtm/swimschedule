{{-- Class setup (Figma A3): skill levels, pools, and packages and fees, each with Edit and Add. --}}
<x-layouts::app title="Class setup" subtitle="Manage skill levels, pools and packages">
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <x-card title="Skill levels" data-setup="skill-levels">
            <ul class="divide-y divide-border">
                @foreach ($skillLevels as $level)
                    <x-setup-item :title="$level->name" :detail="$level->description" :edit-route="['admin.skill-levels.edit', $level]" />
                @endforeach
            </ul>
            @include('admin.class-setup.partials.add-button', ['route' => 'admin.skill-levels.create', 'label' => 'Add skill level'])
        </x-card>

        <x-card title="Pools" data-setup="pools">
            <ul class="divide-y divide-border">
                @foreach ($pools as $pool)
                    <x-setup-item :title="$pool->name" :detail="$pool->lane_count.' '.Str::plural('lane', $pool->lane_count)" :edit-route="['admin.pools.edit', $pool]" />
                @endforeach
            </ul>
            @include('admin.class-setup.partials.add-button', ['route' => 'admin.pools.create', 'label' => 'Add pool'])
        </x-card>

        <x-card title="Packages and fees" data-setup="packages">
            <ul class="divide-y divide-border">
                @foreach ($packages as $package)
                    <x-setup-item
                        :title="$package->name"
                        :detail="'RM '.$package->fee.' · '.$package->total_classes.' classes · '.$package->skillLevel->name"
                        :edit-route="['admin.packages.edit', $package]"
                    />
                @endforeach
            </ul>
            @include('admin.class-setup.partials.add-button', ['route' => 'admin.packages.create', 'label' => 'Add package'])
        </x-card>
    </div>
</x-layouts::app>
