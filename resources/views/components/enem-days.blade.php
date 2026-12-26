@props(['filters', 'context' => [], 'catalog' => false])

@php
    $route = $catalog ? 'catalog.index' : 'exam.index';
    $anchor = $catalog ? '#exam-days' : '';
    $edition = \Illuminate\Support\Arr::except($filters, ['exam_day', 'language']);
    $selection = ['area', 'discipline', 'topic', 'role'];
    $otherDay = \Illuminate\Support\Arr::except($edition, $selection);
    $day = $filters['exam_day'] ?? null;
@endphp
<div class="day-picker" id="exam-days" tabindex="-1" data-return-focus>
    @if ($catalog && $day === null)
        <p class="hint">{{ __('Escolha o dia e o idioma para iniciar um treino ou simulado da edição.') }}</p>
    @endif
    <nav class="catalog-actions" aria-label="{{ __('Dia e idioma do ENEM') }}">
        @if ($catalog)
            <a class="button secondary" href="{{ route($route, $edition) }}{{ $anchor }}" @if ($day === null) aria-current="page" @endif>{{ __('Todos os itens') }}</a>
        @endif
        @foreach (\App\Actions\Catalog\ListEligibleQuestions::ENEM_LANGUAGES as $code => $language)
            @php($active = ($filters['language'] ?? null) === $code)
            <a class="button secondary" href="{{ route($route, ($active ? $edition : $otherDay) + ['exam_day' => 1, 'language' => $code] + $context) }}{{ $anchor }}"
                @if ($active) aria-current="page" @endif>{{ __('1º dia · :language', ['language' => __($language)]) }}</a>
        @endforeach
        <a class="button secondary" href="{{ route($route, ($day === 2 ? $edition : $otherDay) + ['exam_day' => 2] + $context) }}{{ $anchor }}"
            @if ($day === 2) aria-current="page" @endif>{{ __('2º dia') }}</a>
    </nav>
    @if ($edition !== $otherDay)
        <p class="hint">{{ __('Ao trocar de dia ou idioma, a seleção de assuntos e cargos será redefinida.') }}</p>
    @endif
</div>
