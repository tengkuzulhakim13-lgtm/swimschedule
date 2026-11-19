<x-styleguide.section title="Status badges" description="x-badge status=&quot;...&quot;. Green = done or good, amber = waiting, red = refused or a problem.">
    @foreach (\App\Enums\BadgeTone::cases() as $tone)
        <div class="flex flex-wrap items-center gap-2 py-2">
            <span class="w-20 text-sm text-muted">{{ ucfirst($tone->value) }}</span>
            @foreach (\App\Enums\BadgeStatus::cases() as $status)
                @if ($status->tone() === $tone)
                    <x-badge :status="$status" />
                @endif
            @endforeach
        </div>
    @endforeach
</x-styleguide.section>
