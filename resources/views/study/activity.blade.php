<x-layout :title="$title" :back="\App\Study\StudyPaths::back($context)" mode="selection">
    <section class="screen selection" aria-labelledby="activity-heading">
        <header class="lead">
            <p class="hint">{{ $subtitle }}</p>
            <h1 id="activity-heading" tabindex="-1">{{ $title }}</h1>
            @if ($count > 0)
                <p class="hint">{{ trans_choice(':count questão disponível|:count questões disponíveis', $count) }}</p>
            @endif
        </header>
        @if ($count > 0)
            @php($byDay = \App\Actions\Catalog\ListEligibleQuestions::isEnem($filters['exam'] ?? null))
            <div class="activity-mode">
                @if ($byDay)
                    <section class="editor-card">
                        <h2>{{ __('Treino') }}</h2>
                        <p>{{ __('Pratique por dia e idioma, com correção imediata.') }}</p>
                        <a class="button" href="{{ route('catalog.index', $filters) }}#exam-days">{{ __('Escolher dia e idioma') }}</a>
                    </section>
                @else
                <form method="post" action="{{ route('practice.start') }}" class="editor-card">
                    @csrf
                    @foreach ($filters + $context as $field => $value)
                        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                    @endforeach
                    <input type="hidden" name="count" value="{{ min(10, $count) }}">
                    <h2>{{ __('Treino') }}</h2>
                    <p>{{ trans_choice(':count questão com correção imediata.|:count questões com correção imediata.', min(10, $count)) }}</p>
                    <button class="button" type="submit">{{ __('Começar treino') }}</button>
                </form>
                @endif
                @unless ($isInterview || (config('questions.public_preview') && ! config('questions.preview_papers')))
                    <section class="editor-card">
                        <h2>{{ __('Simulado') }}</h2>
                        <p>{{ __('Escolha a quantidade de questões e veja a correção no final.') }}</p>
                        @unless (auth()->user()?->hasVerifiedEmail() || config('questions.preview_papers'))
                            <p class="hint">{{ __('Requer conta verificada.') }}</p>
                        @endunless
                        <a class="button secondary" href="{{ route('exam.index', $filters + $context) }}">{{ __('Montar simulado') }}</a>
                    </section>
                @endunless
            </div>
            @unless ($byDay)
                <div class="actions">
                    <a class="text-link" href="{{ route('catalog.index', $filters) }}">{{ __('Ver todas as questões') }}</a>
                </div>
            @endunless
        @endif
        @if ($count === 0 && ! $isInterview)
            <div class="editor-card">
                <p>{{ __('As questões desta atividade estão em preparação para o treino.') }}</p>
            </div>
        @endif
        @if ($sources !== [] && $isInterview)
            <section class="study-sources" aria-labelledby="sources-heading">
                <h2 id="sources-heading">{{ __('Preparação para entrevista') }}</h2>
                <ul>
                    @foreach ($sources as $source)
                        @continue(isset($source['key_url']))
                        <li class="editor-card">
                            <h3>{{ __($source['title']) }}</h3>
                            <p class="hint">{{ __($source['description']) }}</p>
                            <div class="actions source-actions">
                                <a class="button secondary" href="{{ $source['url'] }}" aria-label="{{ __('Abrir fonte de :title', ['title' => __($source['title'])]) }}">{{ __('Abrir fonte') }} <span aria-hidden="true">↗</span></a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @elseif ($count === 0 && $isInterview)
            <div class="actions"><a class="button secondary" href="{{ route('catalog.index') }}">{{ __('Explorar catálogo') }}</a></div>
        @endif
    </section>
</x-layout>
