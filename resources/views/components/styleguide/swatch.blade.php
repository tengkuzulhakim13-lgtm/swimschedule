@props(['name', 'token', 'swatch'])

<div class="overflow-hidden rounded-control border border-border bg-card">
    <div data-swatch class="h-16 {{ $swatch }}"></div>
    <div class="p-3 text-sm">
        <p class="font-semibold">{{ $name }}</p>
        <p class="text-muted"><code>{{ $token }}</code></p>
        <p class="font-mono text-xs text-muted" data-swatch-value>…</p>
    </div>
</div>
