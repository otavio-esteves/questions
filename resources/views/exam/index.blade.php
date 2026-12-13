@php($activityTitle = \App\Study\StudyPaths::title($context))
<x-layout :title="__('Simulados')" :back="\App\Study\StudyPaths::back($context)" mode="selection">
    <section class="screen selection reveal" aria-labelledby="exam-title">
        <header class="lead">
            <h1 id="exam-title">{{ $activityTitle ?? __('Simulados') }}</h1>
        </header>
        <x-editorial-errors />
        <form class="editor-form" method="post" action="{{ route('exam.start') }}">
            @csrf
            @foreach ($filters + $context as $field => $value)
                <input name="{{ $field }}" type="hidden" value="{{ $value }}">
            @endforeach
            @if ($filters && ! $activityTitle)
                <p class="hint">{{ __('O simulado usa seus filtros do catálogo.') }}</p>
            @endif
            <div class="catalog-filter-grid">
                <div class="field">
                    <label for="count">{{ __('Quantidade de questões') }}</label>
                    <input name="count" id="count" type="number" min="1" max="50" value="{{ old('count', $defaultCount) }}" required>
                </div>
                <div class="field">
                    <label for="duration">{{ __('Tempo em minutos') }}</label>
                    <input name="duration" id="duration" type="number" min="5" max="180" placeholder="{{ __('Sem limite') }}" value="{{ old('duration') }}">
                </div>
            </div>
            <div class="catalog-actions"><button type="submit" class="button">{{ __('Iniciar simulado') }}</button></div>
        </form>
        <ul class="catalog-list">
            @forelse ($sessions as $session)
                <li>
                    <p>{{ trans_choice(':count questão|:count questões', $session->item_count) }} · {{ $session->started_at->setTimezone(auth()->user()->timezone)->format('d/m/Y H:i') }}</p>
                    <a class="text-link" href="{{ route('exam.show', $session->public_id) }}">{{ $session->status === 'active' ? __('Retomar simulado') : __('Ver resultado') }}</a>
                </li>
            @empty
                <li>{{ __('Você ainda não iniciou um simulado.') }}</li>
            @endforelse
        </ul>
        <x-page-nav :page="$sessions" />
    </section>
</x-layout>
