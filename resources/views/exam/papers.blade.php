<x-layout :title="__('Provas e simulados')" :back="route('study.selection')" mode="selection">
    <section class="screen selection" aria-labelledby="papers-heading">
        <header class="lead">
            <h1 id="papers-heading">{{ config('questions.public_preview') ? __('Provas') : __('Provas e simulados') }}</h1>
            <p class="hint">{{ __('Escolha uma edição para estudar.') }}</p>
        </header>

        <ul class="catalog-list paper-list">
            @forelse ($editions as $edition)
                <li>
                    <div class="paper-info">
                        <h2>{{ $edition['title'] }}</h2>
                        <p class="hint">
                            {{ trans_choice(':count questão no banco|:count questões no banco', $edition['count']) }}
                            @if (\App\Actions\Catalog\ListEligibleQuestions::isEnem($edition['filters']['exam']))
                                · {{ __('Dois dias · Inglês e espanhol') }}
                            @elseif (isset(\App\Actions\Catalog\ListEligibleQuestions::TYPE_TWO_ORDER[$edition['filters']['exam']]))
                                · {{ __('Cadernos tipo 1 e tipo 2') }}
                            @endif
                        </p>
                    </div>
                    <div class="actions record-actions">
                        <a class="button secondary" href="{{ route('catalog.index', $edition['filters']) }}">
                            {{ __('Praticar') }} <span class="sr-only">{{ $edition['title'] }}</span>
                        </a>
                        @if (! config('questions.public_preview') || config('questions.preview_papers'))
                            <a class="button ghost" href="{{ route('exam.index', $edition['filters']) }}">
                                {{ __('Simulado') }} <span class="sr-only">{{ $edition['title'] }}</span>
                            </a>
                        @endif
                    </div>
                </li>
            @empty
                <li>{{ __('As edições aparecem aqui quando suas questões entram no banco.') }}</li>
            @endforelse
        </ul>
        <x-page-nav :page="$editions" />
    </section>
</x-layout>
