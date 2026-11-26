{{--
    One row in a class setup card (Figma A3): title, a muted detail line and an Edit link.
    <x-setup-item title="Pool A" detail="6 lanes" :edit-href="route('admin.pools.edit', $pool)" />
--}}
@props(['title', 'detail' => null, 'editHref' => null])

<li {{ $attributes->class('flex items-center justify-between gap-4 py-3') }}>
    <div class="min-w-0">
        <p class="text-sm text-ink">{{ $title }}</p>
        @if (filled($detail))
            <p class="mt-0.5 text-xs text-muted">{{ $detail }}</p>
        @endif
    </div>

    @if ($editHref)
        <x-table.action :href="$editHref">Edit</x-table.action>
    @endif
</li>
