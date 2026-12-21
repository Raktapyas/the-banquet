@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="font-body text-body-sm tabular-nums text-on-espresso-muted">
            Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-11 items-center rounded-full border border-gold-hairline/15 px-4 font-label text-label-md text-on-espresso-muted/50">
                    Previous
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-11 items-center rounded-full border border-gold-hairline/25 bg-espresso-panel px-4 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:border-gold-hairline/50 hover:text-on-espresso">
                    Previous
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 font-label text-label-md text-on-espresso-muted">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full bg-marigold-gold px-3 font-label text-label-md tabular-nums text-on-marigold-gold">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full border border-gold-hairline/25 bg-espresso-panel px-3 font-label text-label-md tabular-nums text-on-espresso-muted transition-colors duration-state-change hover:border-gold-hairline/50 hover:text-on-espresso">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-11 items-center rounded-full border border-gold-hairline/25 bg-espresso-panel px-4 font-label text-label-md text-on-espresso-muted transition-colors duration-state-change hover:border-gold-hairline/50 hover:text-on-espresso">
                    Next
                </a>
            @else
                <span class="inline-flex min-h-11 items-center rounded-full border border-gold-hairline/15 px-4 font-label text-label-md text-on-espresso-muted/50">
                    Next
                </span>
            @endif
        </div>
    </nav>
@endif
