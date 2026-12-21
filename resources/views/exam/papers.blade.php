<x-layout :title="__('Provas e simulados')" :back="route('study.selection')" mode="selection">
    <section class="screen selection" aria-labelledby="papers-heading">
        <header class="lead">
            <h1 id="papers-heading">{{ __('Provas e simulados') }}</h1>
            <p class="hint">{{ __('Escolha uma edição para responder às questões no Questions e ver o resultado ao terminar.') }}</p>
        </header>

        <ul class="catalog-list">
            @forelse ($editions as $edition => $count)
                <li>
                    <h2>{{ $edition }}</h2>
                    <p class="hint">{{ trans_choice(':count questão no banco|:count questões no banco', $count) }}</p>
                    <div class="actions record-actions">
                        <a class="button" href="{{ route('exam.index', ['exam' => $edition]) }}">
                            {{ __('Montar simulado') }} <span class="sr-only">{{ $edition }}</span>
                        </a>
                        <a class="button secondary" href="{{ route('catalog.index', ['exam' => $edition]) }}">
                            {{ __('Praticar questões') }} <span class="sr-only">{{ $edition }}</span>
                        </a>
                    </div>
                </li>
            @empty
                <li>{{ __('As edições aparecem aqui quando suas questões entram no banco.') }}</li>
            @endforelse
        </ul>
        <div class="actions">
            <a class="text-link" href="{{ route('study.selection', ['objetivo' => 'entrevista']) }}">{{ __('Praticar para entrevistas') }}</a>
        </div>
    </section>
</x-layout>
