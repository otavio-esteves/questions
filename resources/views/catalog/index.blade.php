<x-layout :title="__('Questões')">
    @php
        $taxonomy = ['area' => __('Área'), 'discipline' => __('Disciplina'), 'topic' => __('Assunto')];
        $labels = $taxonomy + ['type' => __('Tipo'), 'difficulty' => __('Dificuldade'), 'exam_series' => __('Série'), 'exam' => __('Prova ou banco'), 'paper_type' => __('Caderno'), 'organization' => __('Banca'), 'year' => __('Ano'), 'role' => __('Cargo')];
        $types = ['single_choice' => __('Resposta única'), 'true_false' => __('Certo ou errado')];
    @endphp
    <section class="editor catalog" aria-labelledby="catalog-title">
        <header>
            <h1 id="catalog-title">{{ __('Catálogo de questões') }}</h1>
            @unless (config('questions.official_catalog_only'))
                <p class="hint">{{ __('Acervo fictício do laboratório de testes.') }}</p>
            @endunless
        </header>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <x-editorial-errors />

        <form class="catalog-filters" method="get" action="{{ route('catalog.index') }}#catalog-results" x-data="catalogFilters">
            @isset($filters['exam_series'])
                <input type="hidden" name="exam_series" value="{{ $filters['exam_series'] }}">
            @endisset
            @foreach (\Illuminate\Support\Arr::only($filters, ['exam_day', 'language', 'paper_type']) as $field => $value)
                <input type="hidden" name="{{ $field }}" value="{{ $value }}" data-edition="{{ $filters['exam'] }}">
            @endforeach
            <div class="catalog-search">
                <div class="field">
                    <label for="q">{{ __('Buscar no enunciado') }}</label>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="200">
                </div>
                <button class="button secondary" type="submit">{{ __('Buscar') }}</button>
            </div>
            <details class="extra-options" @if ($editions->currentPage() > 1) open @endif>
                <summary>{{ __('Refinar filtros') }}</summary>
                <div class="disclosure-body">
                    <div class="catalog-filter-grid">
                        @foreach ($taxonomy as $field => $label)
                            <div class="field">
                                <label for="{{ $field }}">{{ $label }}</label>
                                <select id="{{ $field }}" name="{{ $field }}" x-ref="{{ $field }}" @if ($field !== 'topic') x-on:change="update()" @endif>
                                    <option value="">{{ __('Todos') }}</option>
                                    @foreach ($subjects->get($field, collect())->groupBy('slug') as $slug => $matches)
                                        @php
                                            $parents = $matches->map(fn ($subject) => match ($field) {
                                                'discipline' => $subject->parent?->slug ?? '',
                                                'topic' => ($subject->parent?->parent?->slug ?? '').'/'.($subject->parent?->slug ?? ''),
                                                default => '',
                                            })->unique()->implode(' ');
                                        @endphp
                                        <option value="{{ $slug }}" data-parents="{{ $parents }}" @selected(($filters[$field] ?? '') === $slug)>{{ $matches->first()->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        <div class="field">
                            <label for="type">{{ $labels['type'] }}</label>
                            <select id="type" name="type">
                                <option value="">{{ __('Todos') }}</option>
                                @foreach ($types as $type => $label)
                                    <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="difficulty">{{ $labels['difficulty'] }}</label>
                            <select id="difficulty" name="difficulty">
                                <option value="">{{ __('Todas') }}</option>
                                @foreach (['easy', 'medium', 'hard'] as $level)
                                    <option value="{{ $level }}" @selected(($filters['difficulty'] ?? '') === $level)>{{ __('editorial.difficulty.'.$level) }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($editions->isNotEmpty() || isset($filters['exam']))
                            <div class="field">
                                <label for="exam">{{ $labels['exam'] }}</label>
                                <select id="exam" name="exam" x-on:change="updateEdition">
                                    <option value="">{{ __('Todas') }}</option>
                                    @foreach ($editions as $row)
                                        <option value="{{ $row->edition }}" @selected(($filters['exam'] ?? null) === $row->edition)>{{ $row->edition }}</option>
                                    @endforeach
                                    @if (isset($filters['exam']) && ! $editions->getCollection()->contains('edition', $filters['exam']))
                                        <option value="{{ $filters['exam'] }}" selected>{{ $filters['exam'] }}</option>
                                    @endif
                                </select>
                                <x-page-nav :page="$editions" anchor="#exam" :label="__('Paginação de provas')" />
                            </div>
                        @endif
                        <div class="field">
                            <label for="organization">{{ $labels['organization'] }}</label>
                            <input id="organization" name="organization" value="{{ $filters['organization'] ?? '' }}" maxlength="200">
                        </div>
                        <div class="field">
                            <label for="year">{{ $labels['year'] }}</label>
                            <input id="year" name="year" type="number" min="1900" max="2100" value="{{ $filters['year'] ?? '' }}">
                        </div>
                        <div class="field">
                            <label for="role">{{ $labels['role'] }}</label>
                            <input id="role" name="role" value="{{ $filters['role'] ?? '' }}" maxlength="200">
                        </div>
                    </div>
                    <p class="hint" role="status" x-show="adjusted" x-cloak>{{ __('Filtros incompatíveis foram retirados da seleção. Aplique para atualizar os resultados.') }}</p>
                    <button class="button secondary" type="submit">{{ __('Aplicar filtros') }}</button>
                </div>
            </details>
        </form>

        @if (array_intersect_key($filters, $labels))
            <ul class="filter-chips" aria-label="{{ __('Filtros aplicados') }}">
                @foreach (array_intersect_key($filters, $labels) as $field => $value)
                    @php
                        $valueLabel = match ($field) {
                            'area', 'discipline', 'topic' => $subjects->get($field, collect())->firstWhere('slug', $value)?->label ?? $value,
                            'type' => $types[$value],
                            'difficulty' => __('editorial.difficulty.'.$value),
                            'exam_series' => __('ENEM'),
                            'paper_type' => __('Tipo :number', ['number' => $value]),
                            default => $value,
                        };
                    @endphp
                    <li>
                        <a href="{{ route('catalog.index', \Illuminate\Support\Arr::except($filters, $field === 'exam' ? ['exam', 'exam_day', 'language', 'paper_type'] : $field)) }}#catalog-results"
                            aria-label="{{ __('Remover filtro :label', ['label' => $labels[$field].' · '.$valueLabel]) }}">{{ $labels[$field] }} · {{ $valueLabel }} <span aria-hidden="true">×</span></a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if (\App\Actions\Catalog\ListEligibleQuestions::isEnem($filters['exam'] ?? null))
            <x-enem-days :filters="$filters" catalog />
        @endif

        <div class="catalog-results" id="catalog-results" tabindex="-1" data-return-focus>
            <h2 class="sr-only">{{ __('Resultados do catálogo') }}</h2>
            <p class="hint">{{ trans_choice(':count questão disponível|:count questões disponíveis', $questions->total()) }}</p>
            @if ($questions->isNotEmpty() && ! $ambiguous && (! \App\Actions\Catalog\ListEligibleQuestions::isEnem($filters['exam'] ?? null) || isset($filters['exam_day'])))
                <form method="post" action="{{ route('practice.start') }}" class="catalog-actions">
                    @csrf
                    @foreach ($filters as $field => $value)
                        <input name="{{ $field }}" type="hidden" value="{{ $value }}">
                    @endforeach
                    <button type="submit" class="button">{{ __('Começar treino') }}</button>
                    @if (auth()->user()?->hasVerifiedEmail() || config('questions.preview_papers'))
                        <a class="button secondary" href="{{ route('exam.index', $filters) }}">{{ __('Montar simulado') }}</a>
                    @endif
                </form>
            @endif
        </div>
        @if ($questions->isEmpty())
            <div class="catalog-empty">
                <p>{{ $filters ? __('Nenhuma questão disponível com esses filtros.') : __('Nenhuma questão disponível no catálogo.') }}</p>
                @if ($filters)
                    <p class="hint">{{ __('Tente remover um filtro acima ou buscar outro termo.') }}</p>
                    <div class="actions"><a class="button secondary" href="{{ route('catalog.index') }}#catalog-results">{{ __('Limpar busca e filtros') }}</a></div>
                @else
                    <div class="actions"><a class="button secondary" href="{{ route('study.selection') }}">{{ __('Escolher um tema') }}</a></div>
                @endif
            </div>
        @else
            @if ($ambiguous)
                <div class="catalog-actions">
                    <a class="button" href="{{ route('paper.index', $filters) }}">{{ __('Escolher edição por ano e banca') }}</a>
                </div>
            @endif
            <ul class="catalog-list question-list">
                @foreach ($questions as $item)
                    <li>
                        <p class="hint">
                            @if ($item['exam'] && ($filters['exam'] ?? null) !== $item['exam']){{ $item['exam'] }} · @endif
                            @if ($item['number']){{ __('Questão :number', ['number' => $item['number']]) }} · @endif
                            {{ $item['discipline'] }}
                            @if ($item['topic'] !== $item['discipline']) · {{ $item['topic'] }}@endif
                            @if (!$item['exam'] || $item['exam'] === \App\Actions\Catalog\ListEligibleQuestions::CNH_BANK) · {{ __('editorial.difficulty.'.$item['difficulty']) }}@endif
                        </p>
                        <p class="catalog-prompt">{{ $item['prompt'] }}</p>
                        <div class="actions question-row-actions">
                            <x-practice-question :question="$item['id']" />
                            <x-question-credits :question="$item" />
                            @unless (config('questions.public_preview'))
                            <x-context-menu :label="__('Opções da questão')" compact>
                                <a class="nav-link" href="{{ route('catalog.report', ['question' => $item['id']]) }}">{{ __('Denunciar questão') }}</a>
                            </x-context-menu>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
            <x-page-nav :page="$questions" anchor="#catalog-results" />

        @endif
    </section>
</x-layout>
