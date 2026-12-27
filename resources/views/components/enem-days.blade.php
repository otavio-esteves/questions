@props(['days', 'filters', 'context' => [], 'route' => 'exam.index'])

@php
    $catalog = $route === 'catalog.index';
    $anchor = $catalog ? '#catalog-results' : '';
    $origin = isset($context['catalog_page']) ? ['catalog_page' => 1] + $context : $context;
@endphp
<div class="day-picker" id="exam-days" tabindex="-1" data-return-focus>
    @if (!isset($filters['exam_day']))
        <p class="hint">{{ __('Escolha o dia e o idioma para iniciar um treino ou simulado da edição.') }}</p>
    @endif
    <nav class="catalog-actions" aria-label="{{ __('Dia e idioma do ENEM') }}">
        @if ($catalog)
            <a class="button secondary" href="{{ route($route, \Illuminate\Support\Arr::except($filters, ['exam_day', 'language', 'number']) + $origin) }}{{ $anchor }}" @if (!isset($filters['exam_day'])) aria-current="page" @endif>{{ __('Todos os itens') }}</a>
        @endif
        @foreach ($days as $day)
            <a class="button secondary" data-exam-switch href="{{ route($route, $day['filters'] + ($day['active'] ? $context : $origin)) }}{{ $anchor }}"
                @if ($day['active']) aria-current="page" @endif>
                <span>{{ $day['label'] }}@if ($day['clears'])<small>{{ __('Remover filtros incompatíveis') }}</small>@endif</span>
            </a>
        @endforeach
    </nav>
    @if (array_any($days, fn ($day) => $day['clears']))
        <p class="hint">{{ __('Ao trocar de dia ou idioma, confira os filtros indicados.') }}</p>
    @endif
</div>
