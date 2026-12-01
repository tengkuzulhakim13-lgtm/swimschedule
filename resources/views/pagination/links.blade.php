{{--
    Page links for every paginated list (set as the default view in AppServiceProvider, UX pass):
    "Showing 1–20 of 47" on the left, Previous, page numbers and Next on the right.
--}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pages" class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <p class="text-muted">
            Showing <span class="font-medium text-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            of <span class="font-medium text-ink">{{ $paginator->total() }}</span>
        </p>

        <ul class="flex items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="inline-flex rounded-control px-3 py-1.5 text-muted">Previous</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex rounded-control border border-border bg-card px-3 py-1.5 font-medium text-primary hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Previous</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="hidden px-2 text-muted sm:block" aria-hidden="true">…</li>
                @else
                    @foreach ($element as $page => $url)
                        <li class="hidden sm:block">
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex min-w-9 justify-center rounded-control bg-primary px-3 py-1.5 font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Page {{ $page }}" class="inline-flex min-w-9 justify-center rounded-control px-3 py-1.5 text-ink hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex rounded-control border border-border bg-card px-3 py-1.5 font-medium text-primary hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Next</a>
                @else
                    <span aria-disabled="true" class="inline-flex rounded-control px-3 py-1.5 text-muted">Next</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
