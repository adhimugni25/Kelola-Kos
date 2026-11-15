<div class="pagination-list">
    @if ($paginator->onFirstPage())
        <span class="pagination-control is-disabled" aria-disabled="true">Sebelumnya</span>
    @else
        <a class="pagination-control" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>
    @endif

    @foreach ($elements as $element)
        @if (is_string($element))
            <span class="pagination-ellipsis" aria-hidden="true">{{ $element }}</span>
        @endif

        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page === $paginator->currentPage())
                    <span class="pagination-page is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="pagination-page" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach
        @endif
    @endforeach

    @if ($paginator->hasMorePages())
        <a class="pagination-control" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>
    @else
        <span class="pagination-control is-disabled" aria-disabled="true">Berikutnya</span>
    @endif
</div>
