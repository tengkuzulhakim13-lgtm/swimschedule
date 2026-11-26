<x-sidebar :role-label="$menu->roleLabel" {{ $attributes }}>
    @foreach ($menu->items as $item)
        <x-sidebar.item :href="$item['href']" :active="$item['active']" :available="$item['available']">{{ $item['label'] }}</x-sidebar.item>
    @endforeach

    <x-slot:bottom>
        <x-logout-button />
    </x-slot>
</x-sidebar>
