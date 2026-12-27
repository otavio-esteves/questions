<x-layout :title="__('Provas e simulados')" :back="route('study.selection')" mode="selection">
    <section class="screen selection" aria-labelledby="papers-heading">
        <header class="lead">
            <h1 id="papers-heading">{{ config('questions.public_preview') ? __('Provas') : __('Provas e simulados') }}</h1>
            <p class="hint">{{ __('Escolha uma prova ou banco de questões.') }}</p>
        </header>

        @if ($editions->isEmpty())
            <p>{{ __('As edições aparecem aqui quando suas questões entram no banco.') }}</p>
        @endif
        <div class="paper-groups">
            @foreach (['enem' => __('ENEM'), 'oab' => __('OAB'), 'cnh' => __('CNH'), 'concursos' => __('Concursos')] as $family => $title)
                @continue(!$groups->has($family))
                <details class="paper-family" name="editions" @if ($groups->count() === 1) open @endif>
                    <summary class="choice" id="family-{{ $family }}" data-return-focus>
                        <span class="choice-copy">
                            <strong>{{ $title }}</strong>
                            <span class="hint">{{ trans_choice(':count edição|:count edições', $groups[$family]->count()) }}</span>
                        </span>
                    </summary>
                    <ul class="choice-list paper-list">
                        @foreach ($groups[$family] as $edition)
                            <li>
                                <a class="choice" href="{{ route('paper.edition', $edition['filters']) }}">
                                <span class="choice-copy">
                                    <strong>{{ $edition['title'] }}</strong>
                                    <span class="hint">
                                        {{ trans_choice(':count questão no banco|:count questões no banco', $edition['count']) }}
                                        @if (\App\Actions\Catalog\ListEligibleQuestions::isEnem($edition['filters']['exam']))
                                            · {{ __('Dois dias · Inglês e espanhol') }}
                                        @elseif (isset(\App\Actions\Catalog\ListEligibleQuestions::TYPE_TWO_ORDER[$edition['filters']['exam']]))
                                            · {{ __('Cadernos tipo 1 e tipo 2') }}
                                        @endif
                                    </span>
                                </span>
                                <span class="choice-arrow" aria-hidden="true">→</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
        </div>
        <x-page-nav :page="$editions" />
    </section>
</x-layout>
