@props(['filters', 'context' => [], 'route' => 'exam.index'])

@php
    $type = $filters['paper_type'] ?? 1;
@endphp
<nav class="catalog-actions paper-types" aria-label="{{ __('Caderno da prova') }}">
    @foreach ([1, 2] as $option)
        @php
            $params = $filters + $context;
            if ($option !== $type) {
                unset($params['number']);
                if (isset($params['catalog_page'])) $params['catalog_page'] = 1;
            }
        @endphp
        <a class="button secondary" data-exam-switch href="{{ route($route, ['paper_type' => $option] + $params) }}{{ $route === 'catalog.index' ? '#catalog-results' : '' }}"
            @if ($type === $option) aria-current="page" @endif>
            {{ __('Caderno tipo :type', ['type' => $option]) }}
        </a>
    @endforeach
</nav>
<p class="hint">{{ __('Os dois cadernos têm as mesmas questões em ordens diferentes. A correção indica a numeração do tipo 1.') }}</p>
