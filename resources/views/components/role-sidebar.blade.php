{{-- The role's sidebar: grouped links from config/navigation.php, then the account block (name, Profile, Log out). --}}
<x-sidebar :role-label="$menu->roleLabel" {{ $attributes }}>
    @foreach ($menu->mainItems() as $item)
        @if ($item['group'])
            <li @class(['px-3.5 pb-1 text-xs font-semibold tracking-wide text-muted uppercase', 'pt-4' => ! $loop->first]) data-nav-group>{{ $item['group'] }}</li>
        @endif
        <x-sidebar.item :href="$item['href']" :active="$item['active']" :available="$item['available']" :icon="$item['icon']">{{ $item['label'] }}</x-sidebar.item>
    @endforeach

    <x-slot:bottom>
        @if ($userName)
            <li class="flex items-center gap-2.5 px-3.5 pb-2" data-account-name>
                <x-avatar :name="$userName" />
                <span class="min-w-0 truncate text-sm font-semibold text-ink">{{ $userName }}</span>
            </li>
        @endif
        @foreach ($menu->accountItems() as $item)
            <x-sidebar.item :href="$item['href']" :active="$item['active']" :available="$item['available']" :icon="$item['icon']">{{ $item['label'] }}</x-sidebar.item>
        @endforeach
        <x-logout-button />
    </x-slot>
</x-sidebar>
