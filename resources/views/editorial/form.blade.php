@php
    $title = $revision ? __('Editar questão') : __('Nova questão');
    $extraOptionsOpen = $options->count() > 2 || collect(old('options', []))->slice(2)->contains(
        fn ($option) => filled(data_get($option, 'text')) || filled(data_get($option, 'explanation'))
    );
@endphp

<x-layout :title="$title">
    <section class="editor" aria-labelledby="draft-heading">
        <header>
            <a class="text-link" href="{{ $revision ? route('editorial.show', $revision) : route('editorial.index') }}">{{ __('Voltar') }}</a>
            <h1 id="draft-heading">{{ $title }}</h1>
        </header>

        <x-editorial-errors />

        @if ($objectives->isEmpty())
            <div class="editor-card">
                <p>{{ __('Cadastre um objetivo de aprendizagem na taxonomia antes de criar uma questão.') }}</p>
            </div>
        @else
            <form class="editor-form" action="{{ $revision ? route('editorial.update', $revision) : route('editorial.store') }}" method="post">
                @csrf
                @if ($revision)
                    @method('PUT')
                    <input type="hidden" name="draft_version" value="{{ $revision->draft_version }}">
                @endif

                <div class="editor-card">
                    <div class="field">
                        <label for="objective_id">{{ __('Objetivo de aprendizagem') }}</label>
                        <select name="objective_id" id="objective_id" required>
                            <option value="">{{ __('Selecione um objetivo') }}</option>
                            @foreach ($objectives as $objective)
                                <option value="{{ $objective->id }}" @selected(in_array(old('objective_id', $revision?->learning_objective_id), [$objective->id, (string) $objective->id], true))>
                                    {{ $objective->topic?->label }} · {{ $objective->label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="difficulty">{{ __('Dificuldade editorial') }}</label>
                        <select name="difficulty" id="difficulty" required>
                            @foreach (['easy', 'medium', 'hard'] as $level)
                                <option value="{{ $level }}" @selected(old('difficulty', $revision?->difficulty) === $level)>{{ __('editorial.difficulty.'.$level) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-editorial-field name="stem" :label="__('Enunciado')" :value="$revision?->stem_md" multiline maxlength="20000" required />
                    <x-editorial-field name="explanation" :label="__('Explicação geral')" :value="$revision?->explanation_md" multiline maxlength="30000" required />
                </div>

                <div class="editor-card">
                    <fieldset class="editor-form">
                        <legend>{{ __('Alternativas') }}</legend>
                        <p class="hint">{{ __('Preencha de duas a seis alternativas e marque a correta.') }}</p>
                        @foreach (range(0, 5) as $index)
                            @if ($index === 2)
                                <details class="extra-options" @if ($extraOptionsOpen) open @endif>
                                    <summary>{{ __('Mais alternativas (opcional)') }}</summary>
                            @endif
                            <div class="editor-option">
                                <x-editorial-field :name="'options['.$index.'][text]'" :error-key="'options.'.$index.'.text'"
                                    :label="__('Alternativa :letter', ['letter' => chr(65 + $index)])" :value="$options->get($index)?->text_md"
                                    :required="$index < 2" multiline maxlength="5000" />
                                <x-editorial-field :name="'options['.$index.'][explanation]'" :error-key="'options.'.$index.'.explanation'"
                                    :label="__('Explicação da alternativa :letter', ['letter' => chr(65 + $index)])"
                                    :value="$options->get($index)?->explanation_md" :required="$index < 2" multiline maxlength="5000" />
                                <label class="check-row">
                                    <input type="radio" name="correct" value="{{ $index }}" @checked(in_array(old('correct', $correct), [$index, (string) $index], true)) required>
                                    {{ __('Alternativa :letter correta', ['letter' => chr(65 + $index)]) }}
                                </label>
                            </div>
                            @if ($index === 5)
                                </details>
                            @endif
                        @endforeach
                    </fieldset>
                </div>

                <div class="editor-card">
                    <h2>{{ __('Referência e direitos') }}</h2>
                    <x-editorial-field name="reference_title" :label="__('Título da referência')" :value="$revision?->reference_title" maxlength="255" required />
                    <x-editorial-field name="reference_locator" :label="__('Referência ou derivação autocontida')" :value="$revision?->reference_locator" multiline maxlength="3000" required />
                    <div class="field">
                        <label for="license_code">{{ __('Licença proposta') }}</label>
                        <select name="license_code" id="license_code">
                            @foreach ($licenses as $license)
                                <option value="{{ $license }}" @selected(old('license_code', $revision?->license_code) === $license)>{{ $license === 'pending' ? __('Pendente') : $license }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-editorial-field name="attribution" :label="__('Atribuição pública')" :value="$revision?->attribution" maxlength="255" />
                    <x-editorial-field name="rights_evidence" :label="__('Evidência privada dos direitos')" :value="$revision?->rights_evidence" multiline maxlength="3000" />
                </div>

                <button type="submit" class="button">{{ __('Salvar rascunho') }}</button>
            </form>
        @endif
    </section>
</x-layout>
