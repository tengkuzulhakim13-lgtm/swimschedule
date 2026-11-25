{{-- Calendar title with previous / next buttons (buttons only when their links are given). --}}
@props(['title', 'prevHref' => null, 'nextHref' => null])

<div {{ $attributes->class('flex items-center justify-between gap-4') }}>
    <h2 class="text-lg font-semibold text-ink">{{ $title }}</h2>

    @if ($prevHref || $nextHref)
        <div class="flex gap-2">
            @foreach ([[$prevHref, 'Previous', '<'], [$nextHref, 'Next', '>']] as [$href, $label, $arrow])
                @if ($href)
                    <a href="{{ $href }}" aria-label="{{ $label }}" class="inline-flex size-8 items-center justify-center rounded-control border border-border bg-card text-sm text-ink hover:bg-page focus-visible:outline-2 focus-visible:outline-primary">{{ $arrow }}</a>
                @endif
            @endforeach
        </div>
    @endif
</div>
