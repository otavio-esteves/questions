<x-layout :title="__('Questões')">
    <section class="editor catalog" aria-labelledby="catalog-title">
        <header>
            <h1 id="catalog-title">{{ __('Catálogo de questões') }}</h1>
        </header>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <x-editorial-errors />

        <form class="catalog-filters" method="get" action="{{ route('catalog.index') }}">
            <div class="catalog-filter-grid">
                @foreach (['area' => __('Área'), 'discipline' => __('Disciplina'), 'topic' => __('Assunto')] as $field => $label)
                    <div class="field">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <select id="{{ $field }}" name="{{ $field }}">
                            <option value="">{{ __('Todos') }}</option>
                            @foreach ($subjects->get($field, collect())->unique('slug') as $subject)
                                <option value="{{ $subject->slug }}" @selected(($filters[$field] ?? '') === $subject->slug)>{{ $subject->label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <details class="extra-options" @if (array_intersect_key($filters, array_flip(['type', 'difficulty', 'organization', 'year', 'role']))) open @endif>
                <summary>{{ __('Mais filtros') }}</summary>
                <div class="catalog-filter-grid">
                    <div class="field">
                        <label for="type">{{ __('Tipo') }}</label>
                        <select id="type" name="type">
                            <option value="">{{ __('Todos') }}</option>
                            <option value="single_choice" @selected(($filters['type'] ?? '') === 'single_choice')>{{ __('Resposta única') }}</option>
                            <option value="true_false" @selected(($filters['type'] ?? '') === 'true_false')>{{ __('Certo ou errado') }}</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="difficulty">{{ __('Dificuldade') }}</label>
                        <select id="difficulty" name="difficulty">
                            <option value="">{{ __('Todas') }}</option>
                            @foreach (['easy', 'medium', 'hard'] as $level)
                                <option value="{{ $level }}" @selected(($filters['difficulty'] ?? '') === $level)>{{ __('editorial.difficulty.'.$level) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="organization">{{ __('Banca') }}</label>
                        <input id="organization" name="organization" value="{{ $filters['organization'] ?? '' }}" maxlength="200">
                    </div>
                    <div class="field">
                        <label for="year">{{ __('Ano') }}</label>
                        <input id="year" name="year" type="number" min="1900" max="2100" value="{{ $filters['year'] ?? '' }}">
                    </div>
                    <div class="field">
                        <label for="role">{{ __('Cargo') }}</label>
                        <input id="role" name="role" value="{{ $filters['role'] ?? '' }}" maxlength="200">
                    </div>
                </div>
            </details>
            <div class="catalog-actions">
                <button class="button" type="submit">{{ __('Filtrar questões') }}</button>
                @if ($filters)
                    <a class="nav-link" href="{{ route('catalog.index') }}">{{ __('Limpar filtros') }}</a>
                @endif
            </div>
        </form>

        @if ($questions->isEmpty())
            <p class="catalog-empty">{{ __('Nenhuma questão disponível com esses filtros.') }}</p>
        @else
            <form method="post" action="{{ route('practice.start') }}" class="catalog-actions">
                @csrf
                @foreach ($filters as $field => $value)
                    <input name="{{ $field }}" type="hidden" value="{{ $value }}">
                @endforeach
                <button type="submit" class="button">{{ __('Começar treino') }}</button>
                @if (auth()->user()?->hasVerifiedEmail())
                    <a class="button secondary" href="{{ route('exam.index', $filters) }}">{{ __('Montar simulado') }}</a>
                @endif
            </form>
            <p class="hint">{{ trans_choice(':count questão disponível|:count questões disponíveis', $questions->total()) }}</p>
            <ul class="catalog-list">
                @foreach ($questions as $item)
                    <li>
                        <p class="hint">{{ $item['discipline'] }} · {{ $item['topic'] }}</p>
                        <p>{{ $item['prompt'] }}</p>
                        <div class="catalog-meta">
                            <span class="hint">{{ __('editorial.difficulty.'.$item['difficulty']) }}</span>
                            <div class="catalog-actions">
                                <form method="post" action="{{ route('practice.start') }}">
                                    @csrf
                                    <input type="hidden" name="question" value="{{ $item['id'] }}">
                                    <button class="button secondary" type="submit">{{ __('Praticar questão') }}</button>
                                </form>
                                <a class="text-link" href="{{ route('catalog.report', ['question' => $item['id']]) }}">{{ __('Denunciar questão') }}</a>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <x-page-nav :page="$questions" />
        @endif
    </section>
</x-layout>
