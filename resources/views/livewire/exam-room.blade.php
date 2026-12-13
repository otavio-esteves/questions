<section @class(['screen study', 'result' => $current['phase'] === 'result']) x-data="studySubmission" x-bind:data-submission-pending="locked" x-on:exam-updated.window="$refs.title.focus()" aria-labelledby="exam-heading">
    @php
        $promptUrl = fn (string $id) => in_array($id, $current['prompt_media'] ?? [], true)
            ? route('study.media', ['simulado', $publicId, $current['position'], 'questao', $id]) : null;
        $feedbackUrl = fn (string $id) => in_array($id, $current['feedback_media'] ?? [], true)
            ? route('study.media', ['simulado', $publicId, $current['position'], 'explicacao', $id]) : null;
    @endphp
    @if (in_array($current['phase'], ['active', 'unavailable'], true))
        <x-question-context :title="$activityTitle ?? __('Simulado')" :position="$current['position']" :total="$current['total']">
            <div class="question-controls">
                @if ($current['remaining_ms'] !== null)
                    @php($seconds = max(0, (int) ceil($current['remaining_ms'] / 1000)))
                    <p class="hint" role="timer" aria-label="{{ __('Tempo restante') }}" aria-live="off" data-exam-remaining="{{ $current['remaining_ms'] }}">{{ sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60) }}</p>
                @endif
                <div x-bind:inert="locked"><x-exam-navigation :position="$current['position']" :total="$current['total']" /></div>
            </div>
        </x-question-context>

        @if ($current['phase'] === 'active')
            <div class="markdown question-title" id="exam-heading" role="heading" aria-level="1" x-ref="title" tabindex="-1">
                {{ $markdown->render($current['stem'], $promptUrl) }}
            </div>
            <form class="editor-form" x-on:submit.prevent="send('save', true)" wire:key="exam-answer-{{ $current['position'] }}">
                <fieldset class="practice-options" x-bind:disabled="locked" aria-describedby="exam-selection-error">
                    <legend class="sr-only">{{ __('Alternativas') }}</legend>
                    @foreach ($current['options'] as $option)
                        <label class="practice-option">
                            <input type="radio" name="exam-selection" value="{{ $option['id'] }}" wire:model="selection">
                            <span>{{ $markdown->render($option['text'], $promptUrl, inline: true) }}</span>
                        </label>
                    @endforeach
                    <div class="actions answer-controls">
                        <label class="check-row"><input type="radio" name="exam-selection" value="" wire:model="selection"> {{ __('Deixar em branco') }}</label>
                        <label class="check-row"><input type="checkbox" wire:model="marked"> {{ __('Marcar para revisar') }}</label>
                    </div>
                </fieldset>
                <div id="exam-selection-error">@error('selection')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div class="actions question-actions">
                    <button type="submit" class="button" x-bind:disabled="locked">{{ __('Enviar resposta') }}</button>
                </div>
                <div class="actions" wire:dirty>
                    <p class="hint" role="status">{{ __('Alterações ainda não salvas.') }}</p>
                    <button type="button" class="button ghost" wire:click="discard" x-bind:disabled="locked">{{ __('Desfazer alterações') }}</button>
                </div>
                <x-study-submission-status />
            </form>
        @else
            <h1 id="exam-heading" x-ref="title" tabindex="-1">{{ __('Questão indisponível') }}</h1>
        @endif
        @if ($notice !== '')
            <p role="status">{{ $notice }}</p>
        @endif

        <details class="extra-options exam-review" x-bind:inert="locked">
            <summary>{{ __('Revisar questões') }}</summary>
            <nav class="exam-navigation" aria-label="{{ __('Questões do simulado') }}">
            @foreach ($current['items'] as $item)
                <button class="button secondary" type="button" wire:click="jump({{ $item['position'] }})"
                    @if ($item['position'] === $current['position']) aria-current="step" @endif
                    aria-label="{{ __('Questão :number', ['number' => $item['position']]) }} · {{ $item['answered'] ? __('Respondida') : __('Em branco') }}{{ $item['marked'] ? ' · '.__('Marcada') : '' }}">
                    {{ $item['position'] }}@if ($item['marked'])<span aria-hidden="true"> ·</span>@endif
                </button>
            @endforeach
            </nav>
        </details>
        <div class="actions" x-bind:inert="locked">
            @if ($confirming)
                <p class="hint finish-note">{{ __('Há questões em branco. Elas entram no total do simulado.') }}</p>
                <button class="button" type="button" wire:click="finish">{{ __('Finalizar mesmo assim') }}</button>
                <button class="nav-link" type="button" wire:click="cancelConfirmation">{{ __('Revisar respostas') }}</button>
            @else
                <button class="button secondary" type="button" wire:click="finish">{{ __('Finalizar simulado') }}</button>
            @endif
        </div>
    @elseif ($current['phase'] === 'correction')
        <x-question-context :title="$activityTitle ?? __('Correção do simulado')" :position="$current['position']" :total="$current['total']">
            <x-exam-navigation :position="$current['position']" :total="$current['total']" />
        </x-question-context>
        <header class="lead">
            <h1 id="exam-heading" x-ref="title" tabindex="-1">{{ __('study.'.$current['outcome']) }}</h1>
        </header>
        @if ($current['outcome'] === 'invalid')
            <p>{{ __('Questão indisponível') }}</p>
        @else
            <div class="section explanation stack">
                <div class="markdown explanation-prompt">{{ $markdown->render($current['stem'], $promptUrl) }}</div>
                @foreach ($current['options'] as $option)
                    @if ($current['selection'] === $option['id'])
                        <p class="hint">{{ __('Sua resposta') }} · {{ $markdown->render($option['text'], $promptUrl, inline: true) }}</p>
                    @endif
                    @if ($option['correct'])
                        <p class="success">{{ __('Alternativa correta') }} · {{ $markdown->render($option['text'], $promptUrl, inline: true) }}</p>
                    @endif
                @endforeach
                <div class="markdown">{{ $markdown->render($current['explanation'], $feedbackUrl) }}</div>
                <ul class="answers hint">
                    @foreach ($current['options'] as $option)
                        <li><strong>{{ $markdown->render($option['text'], $promptUrl, inline: true) }}</strong> · {{ $markdown->render($option['explanation'], $feedbackUrl, inline: true) }}</li>
                    @endforeach
                </ul>
            </div>
            <p class="hint">{{ $current['reference_title'] }} · {{ $current['reference_locator'] }} · {{ __('Revisão :number', ['number' => $current['revision']]) }}</p>
        @endif
        <div class="actions">
            <button type="button" class="button secondary" wire:click="showResult">{{ __('Voltar ao resultado') }}</button>
        </div>
    @else
        <header class="lead">
            @if ($activityTitle)<p class="hint">{{ $activityTitle }}</p>@endif
            <h1 id="exam-heading" x-ref="title" tabindex="-1">{{ __('Resultado do simulado') }}</h1>
        </header>
        @if ($current['original'] !== $current['current'])
            <x-exam-score :counts="$current['original']" :title="__('Resultado original')" />
            <x-exam-score :counts="$current['current']" :title="__('Resultado corrigido')" />
            <p class="hint">{{ __('Correção atualizada em :date', ['date' => $current['as_of']->setTimezone(auth()->user()->timezone)->format('d/m/Y H:i')]) }}</p>
        @else
            <x-exam-score :counts="$current['original']" />
        @endif
        <div class="actions">
            <button type="button" class="button" wire:click="seeCorrection">{{ __('Ver correção') }}</button>
            <a class="button secondary" href="{{ route('study.selection') }}">{{ __('Escolher outra atividade') }}</a>
        </div>
    @endif
</section>
