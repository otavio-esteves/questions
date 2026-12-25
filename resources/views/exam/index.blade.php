@php($activityTitle = \App\Study\StudyPaths::title($context))
<x-layout :title="__('Simulados')" :back="\App\Study\StudyPaths::back($context)" mode="selection">
    <section class="screen selection" aria-labelledby="exam-title">
        <header class="lead">
            @if ($activityTitle || isset($filters['exam']))<p class="hint">{{ $activityTitle ?? $filters['exam'] }}</p>@endif
            <h1 id="exam-title">{{ __('Simulados') }}</h1>
        </header>
        <x-personal-study-nav />
        <x-editorial-errors />
        @if ($available > 0)
        <form class="editor-card" method="post" action="{{ route('exam.start') }}">
            @csrf
            @foreach ($filters + $context as $field => $value)
                <input name="{{ $field }}" type="hidden" value="{{ $value }}">
            @endforeach
            <h2>{{ __('Configurar simulado') }}</h2>
            <p class="hint">{{ trans_choice(':count questão disponível|:count questões disponíveis', $available) }} · {{ __('A correção aparece no final.') }}</p>
            @if ($defaultDuration !== null)
                <p class="hint">{{ __('A sugestão para esta edição é de :count questões em :minutes minutos. Você pode ajustar os dois valores.', ['count' => $defaultCount, 'minutes' => $defaultDuration]) }}</p>
            @endif
            @if ($filters && ! $activityTitle)
                <p class="hint">{{ __('O simulado usa seus filtros do catálogo.') }}</p>
            @endif
            <div class="catalog-filter-grid">
                <div class="field">
                    <label for="count">{{ __('Quantidade de questões') }}</label>
                    <input name="count" id="count" type="number" min="1" max="{{ $maxCount }}" value="{{ old('count', $defaultCount) }}" required>
                </div>
                <div class="field">
                    <label for="duration">{{ __('Tempo em minutos') }}</label>
                    <input name="duration" id="duration" type="number" min="5" max="{{ $maxMinutes }}" value="{{ old('duration', $defaultDuration) }}" aria-describedby="duration-note">
                    <p class="hint" id="duration-note">{{ __('Deixe em branco para fazer sem limite. Com tempo, escolha de 5 a :max minutos.', ['max' => $maxMinutes]) }}</p>
                </div>
            </div>
            <div class="catalog-actions"><button type="submit" class="button">{{ __('Iniciar simulado') }}</button></div>
        </form>
        @else
            <div class="editor-card">
                <p>{{ __('Nenhuma questão disponível para montar o simulado com esta seleção.') }}</p>
                <div class="actions"><a class="button secondary" href="{{ route('catalog.index', $filters) }}">{{ __('Voltar ao catálogo') }}</a></div>
            </div>
        @endif
        <h2>{{ __('Seus simulados') }}</h2>
        <ul class="catalog-list">
            @forelse ($sessions as $session)
                <li>
                    <p>{{ trans_choice(':count questão|:count questões', $session->item_count) }} · {{ $session->started_at->setTimezone(auth()->user()->timezone)->format('d/m/Y H:i') }}</p>
                    <a class="text-link" href="{{ route('exam.show', $session->public_id) }}">{{ $session->status === 'active' && ($session->expires_at === null || $session->expires_at->isFuture()) ? __('Retomar simulado') : __('Ver resultado') }}</a>
                </li>
            @empty
                <li>{{ __('Você ainda não iniciou um simulado.') }}</li>
            @endforelse
        </ul>
        <x-page-nav :page="$sessions" />
    </section>
</x-layout>
