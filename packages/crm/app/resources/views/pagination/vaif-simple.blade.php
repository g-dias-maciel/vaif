@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="Paginação">
        <p class="pagination__summary">Página {{ $paginator->currentPage() }}</p>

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

            <span class="pagination__item is-active" aria-current="page">{{ $paginator->currentPage() }}</span>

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
