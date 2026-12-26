@props(['page', 'anchor' => '', 'label' => __('Paginação')])
@if ($page->hasPages())
    <nav class="catalog-actions" aria-label="{{ $label }}">
        @if ($page->previousPageUrl())
            <a class="button secondary" rel="prev" href="{{ $page->previousPageUrl() }}{{ $anchor }}">{{ __('Anterior') }}</a>
        @endif
        <span class="hint">{{ __('Página :current de :total', ['current' => $page->currentPage(), 'total' => $page->lastPage()]) }}</span>
        @if ($page->nextPageUrl())
            <a class="button secondary" rel="next" href="{{ $page->nextPageUrl() }}{{ $anchor }}">{{ __('Próxima') }}</a>
        @endif
    </nav>
@endif
