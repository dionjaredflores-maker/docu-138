@if ($paginator->hasPages())
    <nav class="adm-pagination" role="navigation" aria-label="Pagination Navigation">
        <div class="adm-page-summary">
            Showing <b>{{ $paginator->firstItem() ?? 0 }}</b>–<b>{{ $paginator->lastItem() ?? 0 }}</b> of <b>{{ $paginator->total() }}</b>
        </div>
        <div class="adm-page-links">
            @if ($paginator->onFirstPage())
                <span class="adm-page-btn is-disabled" aria-disabled="true">&lsaquo; Prev</span>
            @else
                <a class="adm-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; Prev</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="adm-page-dots" aria-disabled="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="adm-page-btn is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="adm-page-btn" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="adm-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next &rsaquo;</a>
            @else
                <span class="adm-page-btn is-disabled" aria-disabled="true">Next &rsaquo;</span>
            @endif
        </div>
    </nav>
@endif
