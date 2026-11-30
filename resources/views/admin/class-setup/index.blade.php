{{-- Class setup (Figma A3): skill levels, pools, and packages and fees, each with Edit and Add. --}}
<x-layouts::app title="Class setup" subtitle="Manage skill levels, pools and packages">
    <div class="grid items-start gap-6 lg:grid-cols-3">
        <x-card title="Skill levels" data-setup="skill-levels">
            @if ($skillLevels->isEmpty())
                <x-empty-state message="No skill levels yet. Add the levels you teach, for example Beginner." />
            @endif
            <ul class="divide-y divide-border">
                @foreach ($skillLevels as $level)
                    <x-setup-item :title="$level->name" :detail="$level->description" :edit-href="route('admin.skill-levels.edit', $level)" />
                @endforeach
            </ul>
            <x-button variant="secondary" :href="route('admin.skill-levels.create')" class="mt-2 w-full">Add skill level</x-button>
        </x-card>

        <x-card title="Pools" data-setup="pools">
            @if ($pools->isEmpty())
                <x-empty-state message="No pools yet. Add a pool before creating sessions." />
            @endif
            <ul class="divide-y divide-border">
                @foreach ($pools as $pool)
                    <x-setup-item :title="$pool->name" :detail="$pool->lane_count.' '.Str::plural('lane', $pool->lane_count)" :edit-href="route('admin.pools.edit', $pool)" />
                @endforeach
            </ul>
            <x-button variant="secondary" :href="route('admin.pools.create')" class="mt-2 w-full">Add pool</x-button>
        </x-card>

        <x-card title="Packages and fees" data-setup="packages">
            @if ($packages->isEmpty())
                <x-empty-state :message="$skillLevels->isEmpty() ? 'No packages yet. Add a skill level first; each package has one.' : 'No packages yet. Users can book once a package exists.'" />
            @endif
            <ul class="divide-y divide-border">
                @foreach ($packages as $package)
                    <x-setup-item
                        :title="$package->name"
                        :detail="'RM '.$package->fee.' · '.$package->total_classes.' classes · '.$package->skillLevel->name"
                        :edit-href="route('admin.packages.edit', $package)"
                    />
                @endforeach
            </ul>
            <x-button variant="secondary" :href="route('admin.packages.create')" class="mt-2 w-full">Add package</x-button>
        </x-card>
    </div>
</x-layouts::app>
