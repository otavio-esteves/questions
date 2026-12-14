@php
    $title = $revision ? __('Editar questão') : __('Nova questão');
    $trueFalse = $revision?->type === 'true_false';
    $extraOptionsOpen = $options->count() > 2 || collect(old('options', []))->slice(2)->contains(
        fn ($option) => filled(data_get($option, 'text')) || filled(data_get($option, 'explanation'))
    ) || collect($errors->keys())->contains(fn ($key) => preg_match('/^options\.[2-5]\./', $key) === 1);
    $errorTargets = array_fill_keys(['objective_id', 'difficulty', 'stem', 'explanation', 'change_kind', 'reference_title', 'reference_locator', 'license_code', 'attribution', 'rights_evidence'], true);
@endphp

<x-layout :title="$title">
    <section class="editor" aria-labelledby="draft-heading">
        <header>
            <a class="text-link" href="{{ $revision ? route('editorial.show', $revision) : route('editorial.index') }}">{{ __('Voltar') }}</a>
            <h1 id="draft-heading">{{ $title }}</h1>
            @unless ($objectives->isEmpty())
                <nav class="personal-nav" aria-label="{{ __('Seções do rascunho') }}">
                    <a href="#conteudo-questao">{{ __('Questão') }}</a>
                    <a href="#alternativas">{{ __('Alternativas') }}</a>
                    <a href="#referencia-direitos">{{ __('Referência e direitos') }}</a>
                </nav>
                <button class="button secondary" type="submit" form="editorial-draft">{{ __('Salvar rascunho') }}</button>
            @endunless
        </header>

        @if ($errors->any())
            <section class="editor-card field-error" role="alert" aria-labelledby="draft-error-heading" id="erros-rascunho" tabindex="-1" data-form-error-summary>
                <h2 id="draft-error-heading">{{ __('Corrija as pendências do rascunho') }}</h2>
                <ul>
                    @foreach ($errors->getMessages() as $key => $messages)
                        @php
                            $target = match (true) {
                                isset($errorTargets[$key]) => $key,
                                preg_match('/^options\.[0-5]\.(text|explanation)$/', $key) === 1 => str_replace('.', '-', $key),
                                $key === 'correct', str_starts_with($key, 'options') => 'alternativas',
                                default => null,
                            };
                        @endphp
                        @foreach ($messages as $message)
                            <li>
                                @if ($target)
                                    <a class="text-link" href="#{{ $target }}">{{ $message }}</a>
                                @else
                                    {{ $message }}
                                @endif
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($objectives->isEmpty())
            <div class="editor-card">
                <p>{{ __('Cadastre um objetivo de aprendizagem na taxonomia antes de criar uma questão.') }}</p>
            </div>
        @else
            <form id="editorial-draft" class="editor-form" action="{{ $revision ? route('editorial.update', $revision) : route('editorial.store') }}" method="post">
                @csrf
                @if ($revision)
                    @method('PUT')
                    <input type="hidden" name="draft_version" value="{{ $revision->draft_version }}">
                @endif

                <section class="editor-card" id="conteudo-questao" aria-labelledby="conteudo-questao-title" tabindex="-1">
                    <h2 id="conteudo-questao-title">{{ __('Questão') }}</h2>
                    <div class="field">
                        <label for="objective_id">{{ __('Objetivo de aprendizagem') }}</label>
                        <select name="objective_id" id="objective_id" @error('objective_id') aria-invalid="true" aria-describedby="objective_id-error" @enderror required>
                            <option value="">{{ __('Selecione um objetivo') }}</option>
                            @foreach ($objectives as $objective)
                                <option value="{{ $objective->id }}" @selected(in_array(old('objective_id', $revision?->learning_objective_id), [$objective->id, (string) $objective->id], true))>
                                    {{ $objective->topic?->label }} · {{ $objective->label }}
                                </option>
                            @endforeach
                        </select>
                        @error('objective_id')<p class="field-error" id="objective_id-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="difficulty">{{ __('Dificuldade editorial') }}</label>
                        <select name="difficulty" id="difficulty" @error('difficulty') aria-invalid="true" aria-describedby="difficulty-error" @enderror required>
                            @foreach (['easy', 'medium', 'hard'] as $level)
                                <option value="{{ $level }}" @selected(old('difficulty', $revision?->difficulty) === $level)>{{ __('editorial.difficulty.'.$level) }}</option>
                            @endforeach
                        </select>
                        @error('difficulty')<p class="field-error" id="difficulty-error">{{ $message }}</p>@enderror
                    </div>
                    <x-editorial-field name="stem" :label="__('Enunciado')" :value="$revision?->stem_md" multiline maxlength="20000" required />
                    <x-editorial-field name="explanation" :label="__('Explicação geral')" :value="$revision?->explanation_md" multiline maxlength="30000" required />
                    @if (($revision?->revision_no ?? 1) > 1)
                        <div class="field">
                            <label for="change_kind">{{ __('Tipo de alteração') }}</label>
                            <select id="change_kind" @error('change_kind') aria-invalid="true" aria-describedby="change_kind-error" @enderror name="change_kind" required>
                                <option value="substantive" @selected(old('change_kind', $revision->change_kind) === 'substantive')>{{ __('Substantiva') }}</option>
                                <option value="editorial" @selected(old('change_kind', $revision->change_kind) === 'editorial')>{{ __('Editorial') }}</option>
                            </select>
                        @error('change_kind')<p class="field-error" id="change_kind-error">{{ $message }}</p>@enderror
                            <p class="hint">{{ __('Uma mudança de enunciado, alternativas ou objetivo exige revisão substantiva.') }}</p>
                        </div>
                    @endif
                    <p class="hint">{{ __('O cadastro de imagens abre em outra aba e você pode continuar neste rascunho.') }}</p>
                    <p><a class="text-link" href="{{ route('editorial.media.create') }}" target="_blank" rel="noopener">{{ __('Cadastrar ou consultar imagens (nova aba)') }}</a></p>
                </section>

                <section class="editor-card" id="alternativas" aria-label="{{ __('Alternativas') }}" tabindex="-1">
                    <fieldset class="editor-form">
                        <legend>{{ __('Alternativas') }}</legend>
                        <p class="hint">{{ $trueFalse ? __('Preencha as duas alternativas e marque a correta.') : __('Preencha de duas a seis alternativas e marque a correta.') }}</p>
                        @foreach (range(0, $trueFalse ? 1 : 5) as $index)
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
                </section>

                <section class="editor-card" id="referencia-direitos" aria-labelledby="referencia-direitos-title" tabindex="-1">
                    <h2 id="referencia-direitos-title">{{ __('Referência e direitos') }}</h2>
                    <x-editorial-field name="reference_title" :label="__('Título da referência')" :value="$revision?->reference_title" maxlength="500" required />
                    <x-editorial-field name="reference_locator" :label="__('Referência ou derivação autocontida')" :value="$revision?->reference_locator" multiline maxlength="3000" required />
                    <div class="field">
                        <label for="license_code">{{ __('Licença proposta') }}</label>
                        <select name="license_code" id="license_code" @error('license_code') aria-invalid="true" aria-describedby="license_code-error" @enderror>
                            @foreach ($licenses as $license)
                                <option value="{{ $license }}" @selected(old('license_code', $revision?->license_code) === $license)>{{ $license === 'pending' ? __('Pendente') : $license }}</option>
                            @endforeach
                        </select>
                        @error('license_code')<p class="field-error" id="license_code-error">{{ $message }}</p>@enderror
                    </div>
                    <p class="hint">{{ __('A atribuição acompanha a questão publicada. A evidência de autorização fica restrita à equipe editorial.') }}</p>
                    <x-editorial-field name="attribution" :label="__('Atribuição pública')" :value="$revision?->attribution" maxlength="1000" />
                    <x-editorial-field name="rights_evidence" :label="__('Evidência privada dos direitos')" :value="$revision?->rights_evidence" multiline maxlength="3000" />
                </section>

                <div class="stack">
                    <p class="hint">{{ __('Depois de salvar, confira a prévia e envie para revisão quando o rascunho estiver completo.') }}</p>
                    <button type="submit" class="button">{{ __('Salvar rascunho') }}</button>
                </div>
            </form>
        @endif
    </section>
</x-layout>
