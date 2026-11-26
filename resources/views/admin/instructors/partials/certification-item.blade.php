{{-- One certification in the detail panel: name, expiry date and whether it is still valid. --}}
<li class="flex items-center justify-between gap-4 py-3" data-certification="{{ $certification->id }}">
    <div class="min-w-0">
        <p class="text-sm font-medium text-ink">{{ $certification->name }}</p>
        <p class="mt-0.5 text-xs text-muted">Expires {{ $certification->expiry_date->format('d M Y') }}</p>
    </div>
    <x-badge :status="$certification->status()->badge()" :label="ucfirst($certification->status()->label())" />
</li>
