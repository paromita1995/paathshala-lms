@if ($paginator->hasPages())
    <nav class="pager" aria-label="Pages">
        <span>{{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
        <span class="end">
            @if (! $paginator->onFirstPage())<a class="btn small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
            @if ($paginator->hasMorePages())<a class="btn small" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@endif
        </span>
    </nav>
@endif
