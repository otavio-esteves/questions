<section @class(['screen study', 'underline-emphasis' => str_starts_with($current['attribution'] ?? '', 'FGV · '), 'result' => $current['phase'] === 'result']) x-data="studySubmission" x-bind:data-submission-pending="locked" x-on:exam-updated.window="$refs.title.focus()"
    x-on:exam-confirmation.window="$refs.confirmation.focus()"
    x-on:exam-save-required.window="$refs.saveWarning.focus()"
    x-on:exam-review.window="focusExamReview()"
    x-on:exam-draft-discarded.window="focusExamAnswer()"
    x-on:beforeunload.window="warnAboutExamDraft" aria-labelledby="exam-heading">
    @php
        $official = isset($current['edition']);
        $promptUrl = fn (string $id, bool $preview = true) => isset($current['prompt_images'][$id])
            ? route('study.media', ['simulado', $publicId, $current['position'], 'questao', $id, 'preview' => $preview ? 1 : null]) : null;
        $feedbackUrl = fn (string $id) => in_array($id, $current['feedback_media'] ?? [], true)
            ? route('study.media', ['simulado', $publicId, $current['position'], 'explicacao', $id]) : null;
    @endphp
    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @if (in_array($current['phase'], ['active', 'unavailable'], true))
        <x-question-context exam :title="$official ? ($current['attribution'] ?: $current['edition']) : $activityTitle ?? __('Simulado')"
            :paper="$current['paper_locator'] ?? null" :locator="$current['reference_locator'] ?? null" :position="$current['position']" :total="$current['total']">
            <x-slot:status>
                <div class="exam-status hint" role="status">
                    <span x-cloak x-show="examDirty">{{ __('Alterações ainda não salvas.') }}</span>
                    @if ($notice !== '' && !$saveRequired)
                        <span x-show="!examDirty">{{ $notice }}</span>
                    @elseif ($current['phase'] === 'active')
                        <span x-show="!examDirty">{{ $current['selection'] === null ? __('Em branco') : __('Resposta salva') }}</span>
                    @endif
                </div>
            </x-slot:status>
            <div class="question-controls">
                @if ($current['remaining_ms'] !== null)
                    @php
                        $seconds = max(0, (int) ceil($current['remaining_ms'] / 1000));
                    @endphp
                    <p class="hint" role="timer" aria-label="{{ __('Tempo restante') }}" aria-live="off" data-exam-remaining="{{ $current['remaining_ms'] }}">{{ sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60) }}</p>
                @endif
                <x-question-navigation :position="$current['position']" :total="$current['total']" method="jump" x-bind:inert="locked" />
            </div>
        </x-question-context>

        @if ($saveRequired && $current['phase'] === 'active')
            <div class="editor-card" x-ref="saveWarning" tabindex="-1" role="group" aria-labelledby="save-warning">
                <p id="save-warning" role="status">{{ $notice }}</p>
                <div class="actions" x-bind:inert="locked">
                    <button type="button" class="button" x-on:click="send('save')">{{ __('Salvar alterações') }}</button>
                    <button type="button" class="button secondary" wire:click="discard">{{ __('Descartar alterações') }}</button>
                </div>
            </div>
        @endif
        @if ($current['phase'] === 'active')
            <div @class(['markdown question-title', 'official-prompt' => $official]) id="exam-heading" role="heading" aria-level="1" x-ref="title" tabindex="-1" wire:key="exam-prompt-{{ $current['position'] }}" data-study-change>
                {{ $markdown->render($current['stem'], $promptUrl, images: $current['prompt_images']) }}
            </div>
            <x-question-credits :show-attribution="!$official" :question="$current" :prompt-url="$promptUrl" />
            <form class="editor-form" x-on:submit.prevent="send('save', true)" wire:key="exam-answer-{{ $current['position'] }}">
                <fieldset class="practice-options" x-ref="examOptions" x-bind:disabled="locked" aria-describedby="exam-selection-error">
                    <legend class="sr-only">{{ __('Alternativas') }}</legend>
                    @foreach ($current['options'] as $option)
                        <label class="practice-option">
                            <input type="radio" name="exam-selection" value="{{ $option['id'] }}" wire:model="selection">
                            <span><x-question-option :question="$current" :option="$option" :index="$loop->index" :markdown="$markdown" :prompt-url="$promptUrl" /></span>
                        </label>
                    @endforeach
                    <x-answer-controls exam />
                </fieldset>
                <div class="selection-error" id="exam-selection-error">@error('selection')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div class="exam-save">
                    <div class="actions question-actions">
                        <button type="submit" class="button" x-bind:disabled="locked">{{ $current['position'] < $current['total'] ? __('Salvar e avançar') : __('Salvar resposta') }}</button>
                        <button type="button" class="button ghost" x-cloak x-show="examDirty" wire:click="discard" x-bind:disabled="locked">{{ __('Desfazer alterações') }}</button>
                    </div>
                </div>
                <x-study-submission-status />
            </form>
        @else
            <h1 id="exam-heading" x-ref="title" tabindex="-1">{{ __('Questão indisponível') }}</h1>
        @endif
        @php
            $counts = array_count_values(array_column($current['items'], 'state'));
            $marked = count(array_filter($current['items'], fn ($item) => $item['marked']));
            $blank = $counts['blank'] ?? 0;
            $invalid = $counts['invalid'] ?? 0;
        @endphp
        <details class="extra-options exam-review" x-ref="map" x-bind:inert="locked">
            <summary x-ref="mapTitle">
                <span>
                    {{ __('Mapa do simulado') }}
                    <span class="hint">
                        {{ trans_choice(':count respondida|:count respondidas', $counts['answered'] ?? 0) }}
                        · {{ __(':count em branco', ['count' => $blank]) }}
                        @if ($invalid > 0)
                            · {{ trans_choice(':count indisponível|:count indisponíveis', $invalid) }}
                        @endif
                        · {{ trans_choice(':count marcada|:count marcadas', $marked) }}
                    </span>
                </span>
            </summary>
            <div class="disclosure-body"><x-exam-map :items="$current['items']" :position="$current['position']" /></div>
        </details>
        @if ($confirming && $blank > 0)
            <section class="editor-card finish-confirmation" x-ref="confirmation" tabindex="-1" aria-labelledby="finish-heading" x-bind:inert="locked" data-study-change>
                <h2 id="finish-heading">{{ __('Finalizar com questões em branco?') }}</h2>
                <p>{{ trans_choice('Há :count questão em branco. Ela entra no total do simulado.|Há :count questões em branco. Elas entram no total do simulado.', $blank) }}</p>
                <div class="actions">
                    <button class="button" type="button" wire:click="finish">{{ __('Finalizar mesmo assim') }}</button>
                    <button class="button secondary" type="button" wire:click="cancelConfirmation">{{ __('Revisar respostas') }}</button>
                </div>
            </section>
        @else
            <div class="actions" x-bind:inert="locked">
                <button class="button secondary" type="button" wire:click="finish">{{ __('Finalizar simulado') }}</button>
            </div>
        @endif
    @elseif ($current['phase'] === 'correction')
        <x-question-context :title="$activityTitle ?? __('Correção do simulado')" :paper="$current['paper_locator'] ?? null" :position="$current['position']" :total="$current['total']">
            <x-question-navigation :position="$current['position']" :total="$current['total']" method="jump" />
        </x-question-context>
        <header class="lead" wire:key="exam-feedback-{{ $current['position'] }}" data-study-change>
            <h1 id="exam-heading" x-ref="title" tabindex="-1">{{ __('study.'.$current['outcome']) }}</h1>
        </header>
        @if ($current['outcome'] === 'invalid')
            <p>{{ __('Questão indisponível') }}</p>
        @else
            <x-question-feedback :question="$current" :markdown="$markdown" :prompt-url="$promptUrl" :feedback-url="$feedbackUrl" :selection="$current['selection']" />
        @endif
        <details class="extra-options">
            <summary>{{ __('Mapa da correção') }}</summary>
            <div class="disclosure-body"><x-exam-map :items="$current['items']" :position="$current['position']" graded /></div>
        </details>
        <div class="actions question-actions">
            <button type="button" class="button secondary" wire:click="showResult">{{ __('Voltar ao resultado') }}</button>
            @if ($current['outcome'] !== 'invalid' && ! config('questions.public_preview'))
                <x-context-menu :label="__('Opções da questão')">
                    <a class="nav-link" href="{{ route('study.report', ['mode' => 'simulado', 'session' => $publicId, 'position' => $current['position']]) }}">{{ __('Denunciar questão') }}</a>
                </x-context-menu>
            @endif
        </div>
    @else
        <header class="lead">
            @if ($activityTitle)<p class="hint">{{ $activityTitle }}</p>@endif
            <h1 id="exam-heading" x-ref="title" tabindex="-1">{{ __('Resultado do simulado') }}</h1>
        </header>
        @if ($current['original'] !== $current['current'])
            <x-exam-score :counts="$current['original']" :title="__('Resultado original')" />
            <x-exam-score :counts="$current['current']" :title="__('Resultado corrigido')" />
            <p class="hint">{{ __('Correção atualizada em :date', ['date' => $current['as_of']->setTimezone(auth()->user()?->timezone ?? 'America/Sao_Paulo')->format('d/m/Y H:i')]) }}</p>
        @else
            <x-exam-score :counts="$current['original']" />
        @endif
        <details class="extra-options result-map">
            <summary>{{ __('Escolher questão para corrigir') }}</summary>
            <div class="disclosure-body"><x-exam-map :items="$current['items']" graded from-result /></div>
        </details>
        <div class="actions">
            <button type="button" class="button" wire:click="seeCorrection">{{ __('Ver correção') }}</button>
            <a class="button secondary" href="{{ route('study.selection') }}">{{ __('Escolher outra atividade') }}</a>
        </div>
    @endif
</section>
