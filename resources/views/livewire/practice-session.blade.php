<section @class(['screen study', 'result' => in_array($current['phase'], ['expired', 'finalized'], true)]) x-data="studySubmission" x-on:practice-updated.window="$refs.title.focus()" aria-labelledby="practice-heading">
    @php
        $promptUrl = fn (string $id) => in_array($id, $current['prompt_media'] ?? [], true)
            ? route('study.media', ['treino', $publicId, $current['position'], 'questao', $id]) : null;
        $feedbackUrl = fn (string $id) => in_array($id, $current['feedback_media'] ?? [], true)
            ? route('study.media', ['treino', $publicId, $current['position'], 'explicacao', $id]) : null;
    @endphp
    @if (in_array($current['phase'], ['pending', 'answered', 'unavailable', 'skipped'], true))
        <x-question-context :title="$activityTitle ?? ($current['topic'] ?? __('Treino'))" :position="$current['position']" :total="$current['total']">
                @if ($current['total'] > 1)
                    <nav class="question-navigation" x-bind:inert="locked" aria-label="{{ __('Navegação entre questões') }}">
                        <button class="question-arrow" type="button" aria-label="{{ __('Questão anterior') }}" wire:click="read({{ $current['position'] - 1 }})" @disabled($current['position'] <= 1)><span aria-hidden="true">‹</span></button>
                        <button class="question-arrow" type="button" aria-label="{{ __('Próxima questão') }}"
                            @if ($current['position'] < $current['cursor']) wire:click="read({{ $current['position'] + 1 }})" @else wire:click="next" @endif
                            @disabled($current['position'] >= $current['total'] || ($current['position'] === $current['cursor'] && $current['phase'] === 'pending'))>
                            <span aria-hidden="true">›</span>
                        </button>
                    </nav>
                @endif
        </x-question-context>
    @endif
    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    @if ($current['phase'] === 'pending')
        <div class="markdown question-title" id="practice-heading" role="heading" aria-level="1" x-ref="title" tabindex="-1">
            {{ $markdown->render($current['stem'], $promptUrl) }}
        </div>
        <form class="editor-form" x-on:submit.prevent="send('submit')" wire:key="prompt-{{ $current['position'] }}">
            <fieldset class="practice-options" x-bind:disabled="locked" aria-describedby="practice-selection-error">
                <legend class="sr-only">{{ __('Alternativas') }}</legend>
                @foreach ($current['options'] as $option)
                    <label class="practice-option">
                        <input type="radio" value="{{ $option['id'] }}" name="selection" wire:model="selection">
                        <span>{{ $markdown->render($option['text'], $promptUrl, inline: true) }}</span>
                    </label>
                @endforeach
            </fieldset>
            <div id="practice-selection-error">@error('selection')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div class="actions question-actions">
                <button type="submit" class="button" x-bind:disabled="locked">{{ __('Enviar resposta') }}</button>
            </div>
            <div class="actions">
                <button type="button" class="button ghost" x-on:click="send('unknown')" x-bind:disabled="locked">{{ __('Não sei') }}</button>
                <button type="button" class="button ghost" x-on:click="send('skip')" x-bind:disabled="locked">{{ __('Pular questão') }}</button>
            </div>
            <x-study-submission-status />
        </form>
    @elseif ($current['phase'] === 'answered')
        <header class="lead"><h1 id="practice-heading" x-ref="title" tabindex="-1">{{ match ($current['kind']) { 'unknown' => __('Você respondeu “Não sei”'), default => $current['outcome'] === 'correct' ? __('Resposta correta') : __('Resposta incorreta') } }}</h1></header>
        <div class="section explanation stack">
            <div class="markdown explanation-prompt">{{ $markdown->render($current['stem'], $promptUrl) }}</div>
            @foreach ($current['options'] as $option)
                @if ($current['selected'] === $option['id'])
                    <p class="hint">{{ __('Sua resposta') }} · {{ $markdown->render($option['text'], $promptUrl, inline: true) }}</p>
                @endif
                @if ($option['correct'])
                    <p class="success">{{ __('Alternativa correta') }} · {{ $markdown->render($option['text'], $promptUrl, inline: true) }}</p>
                @endif
            @endforeach
            <div class="markdown">{{ $markdown->render($current['explanation'], $feedbackUrl) }}</div>
            <ul class="answers hint">
            @foreach ($current['options'] as $option)
                <li>
                    <strong>{{ $markdown->render($option['text'], $promptUrl, inline: true) }}</strong> ·
                    {{ $markdown->render($option['explanation'], $feedbackUrl, inline: true) }}
                </li>
            @endforeach
            </ul>
            <p class="hint">{{ $current['reference_title'] }} · {{ $current['reference_locator'] }} · {{ __('Revisão :number', ['number' => $current['revision']]) }}</p>
        </div>
        <div class="actions">
            @if ($current['position'] === $current['cursor'])
                <button type="button" class="button" wire:click="next" wire:loading.attr="disabled" wire:target="next">
                    {{ $current['position'] === $current['total'] ? __('Ver resultado') : __('Continuar') }}
                </button>
            @endif
            @if (auth()->user()?->hasVerifiedEmail())
                <form action="{{ route('study.bookmarks.store', $current['question_id']) }}" method="post">
                    @csrf
                    <button class="nav-link" type="submit">{{ __('Salvar nos favoritos') }}</button>
                </form>
            @endif
        </div>
    @elseif ($current['phase'] === 'unavailable')
        <h1 id="practice-heading" x-ref="title" tabindex="-1">{{ __('Questão indisponível') }}</h1>
        <p>{{ __('Você pode continuar o treino.') }}</p>
        @if ($current['position'] === $current['cursor'])
            <div class="catalog-actions">
                <button type="button" class="button" wire:click="next" wire:loading.attr="disabled" wire:target="next">{{ __('Continuar') }}</button>
            </div>
        @endif
    @elseif ($current['phase'] === 'skipped')
        <h1 id="practice-heading" x-ref="title" tabindex="-1">{{ __('Questão pulada') }}</h1>
        <div class="markdown practice-prompt">{{ $markdown->render($current['stem'], $promptUrl) }}</div>
    @else
        <header class="lead">
            @if ($activityTitle)<p class="hint">{{ $activityTitle }}</p>@endif
            <h1 id="practice-heading" x-ref="title" tabindex="-1">{{ $current['phase'] === 'expired' ? __('Treino expirado') : __('Treino concluído') }}</h1>
        </header>
        @if (isset($current['score']))
            @php
                $stats = [__('Respondidas') => $current['score']['answered'], __('Em branco') => $current['score']['blank']];
                if ($current['score']['unavailable']) {
                    $stats[__('Indisponíveis')] = $current['score']['unavailable'];
                }
            @endphp
            <x-study-score :correct="$current['score']['correct']" :total="$current['total']" :stats="$stats" />
        @endif
        <div class="actions">
            <a class="button" href="{{ route('study.selection') }}">{{ __('Escolher outra atividade') }}</a>
            @if (auth()->user()?->hasVerifiedEmail())
                <a class="button secondary" href="{{ route('study.history') }}">{{ __('Ver histórico') }}</a>
            @endif
        </div>
    @endif
</section>
