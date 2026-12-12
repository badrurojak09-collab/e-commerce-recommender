@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Navigasi halaman">
        <span class="pager-info">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</span>

        @if ($paginator->onFirstPage())
            <span class="pager-step is-disabled" aria-disabled="true">‹ Sebelumnya</span>
        @else
            <a class="pager-step" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Sebelumnya</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pager-step is-disabled">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pager-num is-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pager-num" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="pager-step" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya ›</a>
        @else
            <span class="pager-step is-disabled" aria-disabled="true">Berikutnya ›</span>
        @endif
    </nav>
@else
    <span class="pager-info">Menampilkan {{ $paginator->count() }} data</span>
@endif
