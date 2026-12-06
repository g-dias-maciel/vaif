@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Paginação">
        <p class="pagination__summary">
            @if ($paginator->firstItem())
                {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}
            @else
                {{ $paginator->count() }}
            @endif
        </p>

        <div class="pagination__links">
            @if ($paginator->onFirstPage())
                <span class="pagination__item is-disabled" aria-disabled="true" aria-label="Página anterior">
                    <x-icon name="chevron-left" />
                </span>
            @else
                <a class="pagination__item" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Página anterior">
                    <x-icon name="chevron-left" />
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pagination__item is-disabled">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pagination__item is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="pagination__item" href="{{ $url }}" aria-label="Ir para página {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="pagination__item" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Próxima página">
                    <x-icon name="chevron-right" />
                </a>
            @else
                <span class="pagination__item is-disabled" aria-disabled="true" aria-label="Próxima página">
                    <x-icon name="chevron-right" />
                </span>
            @endif
        </div>
    </nav>
@endif
