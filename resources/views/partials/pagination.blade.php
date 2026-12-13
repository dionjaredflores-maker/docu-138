@if ($paginator->hasPages())
    <nav class="docu-pagination" role="navigation" aria-label="Pagination Navigation">
        <p class="docu-page-summary">
            Showing <b>{{ $paginator->firstItem() }}</b>–<b>{{ $paginator->lastItem() }}</b> of <b>{{ $paginator->total() }}</b> results
        </p>
        <div class="docu-page-links">
            @if ($paginator->onFirstPage())
                <span class="page-btn is-disabled" aria-disabled="true" aria-label="Previous">&lsaquo; Prev</span>
            @else
                <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous">&lsaquo; Prev</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page-dots" aria-disabled="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page-num is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="page-num" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next">Next &rsaquo;</a>
            @else
                <span class="page-btn is-disabled" aria-disabled="true" aria-label="Next">Next &rsaquo;</span>
            @endif
        </div>
    </nav>
@endif
