<x-layout :title="$title" :back="$back" mode="selection">
    <section class="screen selection" aria-labelledby="activity-heading">
        <header class="lead">
            @if ($subtitle)<p class="hint">{{ $subtitle }}</p>@endif
            <h1 id="activity-heading" tabindex="-1">{{ $title }}</h1>
            @if (isset($filters['organization']) || isset($filters['year']) && !str_contains($title, (string) $filters['year']))
                <p class="hint">{{ implode(' · ', array_filter([$filters['organization'] ?? null, isset($filters['year']) && !str_contains($title, (string) $filters['year']) ? $filters['year'] : null])) }}</p>
            @endif
        </header>
        @if ($days)
            <x-enem-days :days="$days" :filters="$filters" :context="$context" :route="$selectionRoute" />
        @elseif (isset(\App\Actions\Catalog\ListEligibleQuestions::TYPE_TWO_ORDER[$filters['exam'] ?? '']))
            <x-paper-types :filters="$filters" :context="$context" :route="$selectionRoute" />
        @endif
        @if ($count > 0)
            <p class="hint">{{ trans_choice(':count questão disponível|:count questões disponíveis', $count) }}
                · {{ __('study.feedback.'.$feedbackKind) }}
                @if ($days && !isset($filters['exam_day'])) · {{ __('Inclui inglês e espanhol') }} @endif
            </p>
        @endif
        @if ($count > 0 && (!$days || isset($filters['exam_day'])))
            <div class="activity-mode">
                <form method="post" action="{{ route('practice.start') }}" class="editor-card">
                    <x-study-start />
                    @foreach ($filters + $context as $field => $value)
                        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                    @endforeach
                    <input type="hidden" name="count" value="{{ min(10, $count) }}">
                    <h2>{{ __('Treino') }}</h2>
                    <p>{{ __('Correção imediata. Questões inéditas para você aparecem primeiro.') }}</p>
                    <button class="button" type="submit">{{ trans_choice('Treinar :count questão|Treinar :count questões', min(10, $count)) }}</button>
                </form>
                @unless ($isInterview || (config('questions.public_preview') && ! config('questions.preview_papers')))
                    <section class="editor-card">
                        <h2>{{ __('Simulado') }}</h2>
                        <p>{{ __('Escolha a quantidade de questões e veja a correção no final.') }}</p>
                        @unless (auth()->user()?->canStudy() || config('questions.preview_papers'))
                            <p class="hint">{{ __('Requer conta verificada.') }}</p>
                        @endunless
                        <a class="button secondary" href="{{ route('exam.index', $filters + $context) }}">{{ __('Montar simulado') }}</a>
                    </section>
                @endunless
            </div>
        @endif
        @if ($count > 0)
            <div class="actions">
                <a class="button secondary" href="{{ route('catalog.index', $filters + $context) }}#catalog-results">{{ __('Ver questões') }}</a>
            </div>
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
