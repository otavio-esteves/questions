<section @class(['screen study', 'underline-emphasis' => str_starts_with($current['attribution'] ?? '', 'FGV · '), 'result' => in_array($current['phase'], ['expired', 'abandoned', 'finalized'], true)])
    x-data="studySubmission" x-on:practice-updated.window="$refs.title.focus()"
    x-on:practice-explained.window="$refs.explanation.focus()"
    x-on:practice-bookmarked.window="$refs.bookmarkStatus.focus()"
    x-on:practice-explanation-hidden.window="$refs.explanationTrigger.focus()"
    x-on:practice-result-opened.window="focusPracticeResult($event.detail.position)"
    aria-labelledby="practice-heading">
    @php
        $official = isset($current['edition']);
        $promptUrl = fn (string $id, bool $preview = true) => isset($current['prompt_images'][$id])
            ? route('study.media', ['treino', $publicId, $current['position'], 'questao', $id, 'preview' => $preview ? 1 : null]) : null;
        $feedbackUrl = fn (string $id) => in_array($id, $current['feedback_media'] ?? [], true)
            ? \Illuminate\Support\Facades\URL::signedRoute('study.media', ['treino', $publicId, $current['position'], 'explicacao', $id], absolute: false) : null;
        $advanceWithArrow = $current['position'] === $current['cursor'] && $current['position'] < $current['total']
            && in_array($current['phase'], ['answered', 'unavailable'], true);
    @endphp
    @if (in_array($current['phase'], ['pending', 'answered', 'unavailable', 'skipped'], true))
        <x-question-context :title="$official ? ($current['attribution'] ?: $current['edition']) : $activityTitle ?? ($current['topic'] ?? __('Treino'))"
            :paper="$current['paper_locator'] ?? null" :locator="$current['reference_locator'] ?? null" :position="$current['position']" :total="$current['total']">
            @unless ($current['completed'])
                <x-question-navigation :position="$current['position']" :total="$current['total']" :next-through="$current['cursor']"
                    :next-action="$advanceWithArrow ? 'next' : null" method="read" x-bind:inert="locked" />
            @endunless
        </x-question-context>
    @endif
    @if ($current['phase'] === 'pending')
        <div @class(['markdown question-title', 'official-prompt' => $official]) id="practice-heading" role="heading" aria-level="1" x-ref="title" tabindex="-1" wire:key="practice-prompt-{{ $current['position'] }}" data-study-change>
            {{ $markdown->render($current['stem'], $promptUrl, images: $current['prompt_images']) }}
        </div>
        <x-question-credits :show-attribution="!$official" :question="$current" :prompt-url="$promptUrl" />
        @if ($current['position'] === 1 && $current['repeated'] > 0)
            <p class="hint">{{ $current['repeated'] === $current['total']
                ? __('Você já viu todas as questões disponíveis para esta seleção.')
                : __('As questões que você ainda não viu aparecem primeiro neste treino.') }}</p>
        @endif
        <form class="editor-form" x-on:submit.prevent="send('submit')" wire:key="prompt-{{ $current['position'] }}">
            <fieldset class="practice-options" x-ref="practiceOptions" x-on:change="missingAnswer = false" x-bind:disabled="locked" aria-describedby="practice-selection-error">
                <legend class="sr-only">{{ __('Alternativas') }}</legend>
                <div class="selection-error" id="practice-selection-error" @unless ($errors->has('selection')) x-cloak x-show="missingAnswer" @endunless>
                    <p x-show="missingAnswer" class="field-error" role="alert">{{ __('Selecione uma alternativa, deixe em branco ou use “Não sei”.') }}</p>
                    @error('selection')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>
                @foreach ($current['options'] as $option)
                    <label class="practice-option">
                        <input type="radio" value="{{ $option['id'] }}" name="selection" wire:model="selection">
                        <span><x-question-option :question="$current" :option="$option" :index="$loop->index" :markdown="$markdown" :prompt-url="$promptUrl" /></span>
                    </label>
                @endforeach
                <x-answer-controls />
            </fieldset>
            <div class="actions question-actions">
                <button type="submit" class="button" x-bind:disabled="locked">
                    <span x-show="$wire.selection !== ''">{{ __('Enviar resposta') }}</span>
                    <span x-cloak x-show="$wire.selection === ''">{{ __('Avançar sem responder') }}</span>
                </button>
                <x-context-menu :label="__('Outras ações')" x-bind:inert="locked">
                    <div class="explanatory-action">
                        <button type="button" class="nav-link" x-on:click="send('unknown')" x-bind:disabled="locked" aria-describedby="unknown-note">{{ __('Não sei') }}</button>
                        <p class="hint" id="unknown-note">{{ __('Registra a tentativa. Você pode consultar a correção.') }}</p>
                    </div>
                    <div class="explanatory-action">
                        <button type="button" class="nav-link" x-on:click="send('skip')" x-bind:disabled="locked" aria-describedby="skip-note">{{ __('Pular questão') }}</button>
                        <p class="hint" id="skip-note">{{ __('Avança sem registrar uma tentativa.') }}</p>
                    </div>
                </x-context-menu>
            </div>
            <x-study-submission-status />
        </form>
    @elseif ($current['phase'] === 'answered' || ($current['completed'] && $current['phase'] === 'skipped'))
        @php
            $officialKey = ($current['feedback_kind'] ?? null) === 'official_key';
            $status = match (true) {
                $current['phase'] === 'skipped' => __('Questão pulada'),
                $current['kind'] === 'unknown' => __('Você respondeu “Não sei”'),
                $current['outcome'] === 'correct' => __('Resposta correta'),
                default => __('Resposta incorreta'),
            };
        @endphp
        <header class="lead" wire:key="practice-feedback-{{ $current['position'] }}" data-study-change>
            <h1 id="practice-heading" x-ref="title" tabindex="-1">{{ $status }}</h1>
        </header>
        <div class="actions question-actions">
            <button type="button" @class(['button', 'secondary' => isset($current['explanation'])]) x-ref="explanationTrigger"
                @if (isset($current['explanation'])) wire:click="hideExplanation" aria-expanded="true" aria-controls="practice-explanation"
                @else wire:click="explain" aria-expanded="false" @endif>
                @if ($officialKey)
                    {{ isset($current['explanation']) ? __('Ocultar gabarito') : __('Ver gabarito') }}
                @else
                    {{ isset($current['explanation']) ? __('Ocultar explicação') : __('Ver explicação') }}
                @endif
            </button>
            @if ($current['completed'])
                <button type="button" class="button secondary" wire:click="showResults">{{ __('Voltar ao resultado') }}</button>
            @elseif ($current['position'] === $current['cursor'])
                <button type="button" @class(['button', 'secondary' => !isset($current['explanation'])]) wire:click="next" wire:loading.attr="disabled" wire:target="next">
                    {{ $current['position'] === $current['total'] ? __('Ver resultado') : __('Próxima questão') }}
                </button>
            @endif
            @if (!config('questions.public_preview') || auth()->user()?->hasVerifiedEmail())
            <x-context-menu :label="__('Opções da questão')">
                @if (auth()->user()?->hasVerifiedEmail())
                    <button class="nav-link" type="button" wire:click="saveBookmark" wire:loading.attr="disabled" wire:target="saveBookmark">{{ __('Salvar nos favoritos') }}</button>
                @endif
                @unless (config('questions.public_preview'))
                    <a class="nav-link" href="{{ route('study.report', ['mode' => 'treino', 'session' => $publicId, 'position' => $current['position']]) }}">{{ __('Denunciar questão') }}</a>
                @endunless
            </x-context-menu>
            @endif
        </div>
        @if (session('status'))
            <p role="status" x-ref="bookmarkStatus" tabindex="-1">{{ session('status') }}</p>
        @endif
        <details class="extra-options" wire:key="practice-stem-{{ $current['position'] }}">
            <summary>{{ __('Ver enunciado') }}</summary>
            <div @class(['disclosure-body markdown explanation-prompt', 'official-prompt' => $official])>{{ $markdown->render($current['stem'], $promptUrl, images: $current['prompt_images'], lazy: true) }}</div>
        </details>
        @unless (isset($current['explanation']))
            <x-question-credits :show-attribution="!$official" :question="$current" :prompt-url="$promptUrl" />
        @endunless
        @if (isset($current['explanation']))
            <div class="explanation-reveal" id="practice-explanation" role="region" x-ref="explanation" tabindex="-1" aria-label="{{ $officialKey ? __('Gabarito oficial') : __('Explicação') }}" data-study-change>
                <x-question-feedback :question="$current" :markdown="$markdown" :prompt-url="$promptUrl" :feedback-url="$feedbackUrl" :selection="$current['selected']" :show-prompt="false" />
            </div>
        @endif
    @elseif ($current['phase'] === 'unavailable')
        <h1 id="practice-heading" x-ref="title" tabindex="-1">{{ __('Questão indisponível') }}</h1>
        <p>{{ $current['completed'] ? __('A explicação desta questão está indisponível.') : __('Você pode continuar o treino.') }}</p>
        @if ($current['completed'])
            <div class="actions"><button type="button" class="button secondary" wire:click="showResults">{{ __('Voltar ao resultado') }}</button></div>
        @elseif ($current['position'] === $current['cursor'])
            <div class="catalog-actions">
                <button type="button" class="button" wire:click="next" wire:loading.attr="disabled" wire:target="next">{{ __('Continuar') }}</button>
            </div>
        @endif
    @elseif ($current['phase'] === 'skipped')
        <h1 id="practice-heading" x-ref="title" tabindex="-1">{{ __('Questão pulada') }}</h1>
        <div @class(['markdown practice-prompt', 'official-prompt' => $official])>{{ $markdown->render($current['stem'], $promptUrl, images: $current['prompt_images']) }}</div>
        <x-question-credits :show-attribution="!$official" :question="$current" :prompt-url="$promptUrl" />
    @else
        <header class="lead">
            @if ($activityTitle)<p class="hint">{{ $activityTitle }}</p>@endif
            <h1 id="practice-heading" x-ref="title" tabindex="-1">{{ match ($current['phase']) {
                'abandoned' => __('Treino encerrado'),
                'expired' => __('Treino expirado'),
                default => __('Treino concluído'),
            } }}</h1>
        </header>
        @if (isset($current['score']))
            @php
                $stats = [__('Respondidas') => $current['score']['answered'], __('Em branco') => $current['score']['blank']];
                $valid = $current['total'] - $current['score']['unavailable'];
                if ($current['score']['unavailable']) {
                    $stats[__('Indisponíveis')] = $current['score']['unavailable'];
                }
            @endphp
            <x-study-score :correct="$current['score']['correct']" :total="$valid" :stats="$stats" />
        @endif
        @if ($current['review_positions'] ?? [])
            <section class="practice-review" aria-labelledby="practice-review-title">
                <h2 id="practice-review-title">{{ __('Correção das questões') }}</h2>
                <div class="question-map">
                    @foreach ($current['review_positions'] as $position)
                        @php($marked = in_array($position, $current['marked_positions'], true))
                        <button type="button" class="button secondary" id="practice-review-{{ $position }}" wire:click="explain({{ $position }})"
                            aria-label="{{ __('Ver correção da questão :number', ['number' => $position]) }}{{ $marked ? ' · '.__('Marcada') : '' }}">
                            <span>{{ $position }}</span>
                            @if ($marked)<span aria-hidden="true">★</span>@endif
                        </button>
                    @endforeach
                </div>
                @if ($current['marked_positions'])
                    <p class="hint">{{ __('★ Marcada para conferir') }}</p>
                @endif
            </section>
        @endif
        <div class="actions">
            @if ($catalogUrl)
                <a class="button" href="{{ $catalogUrl }}">{{ __('Voltar aos resultados da busca') }}</a>
            @endif
            <a @class(['button', 'secondary' => $catalogUrl]) href="{{ route('study.selection') }}">{{ __('Escolher outra atividade') }}</a>
            @if (auth()->user()?->hasVerifiedEmail())
                <a class="button secondary" href="{{ route('study.history') }}">{{ __('Ver histórico') }}</a>
            @endif
        </div>
    @endif
</section>
