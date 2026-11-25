<x-sidebar :role-label="$roleLabel" {{ $attributes }}>
    @foreach ($items as $item)
        <x-sidebar.item :href="$item['href']" :active="$item['active']">{{ $item['label'] }}</x-sidebar.item>
    @endforeach
</x-sidebar>
