<x-layout :title="__('Questões')" :back="$back">
    @php
        $taxonomy = ['area' => __('Área'), 'discipline' => __('Disciplina'), 'topic' => __('Assunto')];
        $labels = $taxonomy + ['type' => __('Tipo'), 'difficulty' => __('Dificuldade'), 'exam_series' => __('Série'), 'exam' => __('Prova ou banco'), 'paper_type' => __('Caderno'), 'organization' => __('Banca'), 'year' => __('Ano'), 'role' => __('Cargo')];
        $types = ['single_choice' => __('Resposta única'), 'true_false' => __('Certo ou errado')];
        $edition = $filters['exam'] ?? null;
        $identity = isset($context['edition_identity']) ? ['organization', 'year'] : [];
        $chips = \Illuminate\Support\Arr::except($filters, $identity ? [...$identity, 'exam', 'paper_type'] : []);
        $cadernos = isset(\App\Actions\Catalog\ListEligibleQuestions::TYPE_TWO_ORDER[$edition]);
        $selection = $filters + $context + ['catalog_page' => $questions->currentPage()];
        $canTrain = $questions->isNotEmpty() && !$ambiguous && (!$days || isset($filters['exam_day']));
    @endphp
    <section class="editor catalog" aria-labelledby="catalog-title">
        <header>
            <h1 id="catalog-title">{{ __('Questões') }}</h1>
            @unless (config('questions.official_catalog_only'))
                <p class="hint">{{ __('Acervo fictício do laboratório de testes.') }}</p>
            @endunless
        </header>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <x-editorial-errors />

        <form class="catalog-filters" method="get" action="{{ route('catalog.index') }}#catalog-results" x-data="catalogFilters" x-on:submit="submit()">
            @foreach (\Illuminate\Support\Arr::except($context, 'edition_identity') as $field => $value)
                <input name="{{ $field }}" type="hidden" value="{{ $value }}">
            @endforeach
            @isset($filters['exam_series'])
                <input type="hidden" name="exam_series" value="{{ $filters['exam_series'] }}">
            @endisset
            @foreach (\Illuminate\Support\Arr::only($filters + $context, ['exam_day', 'language', 'paper_type', 'number', 'edition_identity']) as $field => $value)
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
                    @if ($editions->isNotEmpty() || isset($filters['exam']))
                        <div class="field">
                            <label for="exam">{{ $labels['exam'] }}</label>
                            <select id="exam" name="exam" x-on:change="updateEdition" x-ref="exam">
                                <option value="">{{ __('Todas') }}</option>
                                @foreach ($editions as $row)
                                    <option value="{{ $row->edition }}" @selected($edition === $row->edition)>{{ $row->edition }}</option>
                                @endforeach
                                @if ($edition && ! $editions->getCollection()->contains('edition', $edition))
                                    <option value="{{ $edition }}" selected>{{ $edition }}</option>
                                @endif
                            </select>
                            <p class="hint edition-name" x-text="edition" x-show="edition">{{ $edition }}</p>
                            <x-page-nav :page="$editions" anchor="#exam" :label="__('Paginação de provas')" />
                        </div>
                    @endif
                    <button class="button secondary catalog-apply" type="submit">{{ __('Aplicar filtros') }}</button>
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
                        @if ($identity)
                            @foreach (\Illuminate\Support\Arr::only($filters, $identity) as $field => $value)
                                <input type="hidden" name="{{ $field }}" value="{{ $value }}" data-edition="{{ $edition }}">
                            @endforeach
                        @else
                        <div class="field">
                            <label for="organization">{{ $labels['organization'] }}</label>
                            <input id="organization" name="organization" value="{{ $filters['organization'] ?? '' }}" maxlength="200">
                        </div>
                        <div class="field">
                            <label for="year">{{ $labels['year'] }}</label>
                            <input id="year" name="year" type="number" min="1900" max="2100" value="{{ $filters['year'] ?? '' }}">
                        </div>
                        @endif
                        <div class="field">
                            <label for="role">{{ $labels['role'] }}</label>
                            <input id="role" name="role" value="{{ $filters['role'] ?? '' }}" maxlength="200">
                        </div>
                    </div>
                    <p class="hint" role="status" x-show="adjusted" x-cloak>{{ __('Filtros incompatíveis foram retirados da seleção. Aplique para atualizar os resultados.') }}</p>
                </div>
            </details>
        </form>

        @if (array_intersect_key($chips, $labels))
            <ul class="filter-chips" aria-label="{{ __('Filtros aplicados') }}">
                @foreach (array_intersect_key($chips, $labels) as $field => $value)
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
                        <a href="{{ route('catalog.index', \Illuminate\Support\Arr::except($filters + $context, $field === 'exam' ? ['exam', 'exam_day', 'language', 'paper_type', 'number', 'edition_identity', ...$identity] : $field)) }}#catalog-results"
                            aria-label="{{ __('Remover filtro :label', ['label' => $labels[$field].' · '.$valueLabel]) }}">{{ $labels[$field] }} · {{ $valueLabel }} <span aria-hidden="true">×</span></a>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="catalog-context" id="catalog-results" tabindex="-1" data-return-focus>
            <div @class(['catalog-meta', 'sr-only' => !$edition])>
                <h2>{{ $edition ?? __('Resultados do catálogo') }}</h2>
                @if ($identity)
                    <a class="text-link" href="{{ route('catalog.index', \Illuminate\Support\Arr::except($filters + $context, ['exam', 'exam_day', 'language', 'paper_type', 'number', 'edition_identity', ...$identity])) }}#catalog-results">{{ __('Remover prova') }}</a>
                @endif
            </div>
            @if ($days)
                <x-enem-days :days="$days" :filters="$filters" :context="$context" route="catalog.index" />
            @elseif ($cadernos)
                <x-paper-types :filters="$filters" :context="$context" route="catalog.index" />
            @endif
            <div class="catalog-results">
            <p class="hint">{{ trans_choice(':count questão disponível|:count questões disponíveis', $questions->total()) }}</p>
            @if ($canTrain)
                <form method="post" action="{{ route('practice.start') }}" class="catalog-actions">
                    @csrf
                    @foreach ($selection as $field => $value)
                        <input name="{{ $field }}" type="hidden" value="{{ $value }}">
                    @endforeach
                    <input name="count" type="hidden" value="{{ min(10, $questions->total()) }}">
                    <button type="submit" class="button">{{ trans_choice('Treinar :count questão|Treinar :count questões', min(10, $questions->total())) }}</button>
                    @if (auth()->user()?->hasVerifiedEmail() || config('questions.preview_papers'))
                        <a class="button secondary" href="{{ route('exam.index', $selection) }}">{{ __('Montar simulado') }}</a>
                    @endif
                </form>
                <p class="hint training-hint">{{ __('Correção imediata · Inéditas primeiro') }} · {{ __('study.feedback.'.$feedbackKind) }}</p>
            @elseif ($questions->isNotEmpty())
                <p class="hint">{{ __('Prática individual com correção imediata.') }}</p>
            @endif
            </div>
            @if ($edition && !$ambiguous && $edition !== \App\Actions\Catalog\ListEligibleQuestions::CNH_BANK)
                <form class="catalog-search question-number" method="get" action="{{ route('catalog.index') }}#catalog-results">
                    @foreach (\Illuminate\Support\Arr::except($filters + $context, 'number') as $field => $value)
                        <input name="{{ $field }}" type="hidden" value="{{ $value }}">
                    @endforeach
                    <div class="field">
                        <label class="sr-only" for="number">{{ __('Número da questão') }}</label>
                        <input name="number" id="number" placeholder="{{ __('Número') }}" type="number" inputmode="numeric" min="1" max="999" required value="{{ $filters['number'] ?? '' }}">
                    </div>
                    <button type="submit" class="button secondary">{{ __('Ir à questão') }}</button>
                </form>
                @isset($filters['number'])
                    <a class="text-link" href="{{ route('catalog.index', \Illuminate\Support\Arr::except($filters + $context, 'number')) }}#catalog-results">{{ __('Ver todas as questões da seleção') }}</a>
                @endisset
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
                    <li id="question-{{ $item['id'] }}" tabindex="-1" data-return-focus>
                        <p class="hint" id="question-meta-{{ $item['id'] }}">
                            @if ($item['exam'])<span @class(['sr-only' => $edition === $item['exam']])>{{ $item['exam'] }} · </span>@endif
                            @if (isset($item['paper_number'])){{ __('Questão :number · Tipo 1, questão :original', ['number' => $item['paper_number'], 'original' => $item['number']]) }} ·
                            @elseif ($item['number']){{ __('Questão :number', ['number' => $item['number']]) }} · @endif
                            {{ $item['discipline'] }}
                            @if ($item['topic'] !== $item['discipline']) · {{ $item['topic'] }}@endif
                            @if (!$item['exam'] || $item['exam'] === \App\Actions\Catalog\ListEligibleQuestions::CNH_BANK) · {{ __('editorial.difficulty.'.$item['difficulty']) }}@endif
                            @if (!$canTrain || $feedbackKind === 'mixed') · {{ __('study.feedback.'.$item['feedback_kind']) }}@endif
                        </p>
                        <p class="catalog-prompt" id="question-prompt-{{ $item['id'] }}">{{ $item['prompt'] }}</p>
                        <x-question-credits :question="$item" />
                        <div class="actions question-row-actions">
                            <x-practice-question :question="$item['id']" :filters="$selection" aria-describedby="question-meta-{{ $item['id'] }} question-prompt-{{ $item['id'] }}" />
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
