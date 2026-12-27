@props(['question', 'markdown', 'promptUrl', 'feedbackUrl', 'selection' => null, 'showPrompt' => true])

@php($feedbackKind = $question['feedback_kind'] ?? 'analysis')
<div class="feedback-body" wire:key="feedback-{{ $question['position'] }}">
    @if ($showPrompt)
        <details class="extra-options">
            <summary>{{ __('Ver enunciado') }}</summary>
            <div @class(['disclosure-body markdown explanation-prompt', 'official-prompt' => isset($question['edition'])])>{{ $markdown->render($question['stem'], $promptUrl, images: $question['prompt_images'], lazy: true) }}</div>
        </details>
    @endif
    <div class="feedback-summary">
        @foreach ($question['options'] as $option)
            @if ($selection === $option['id'] && !$option['correct'])
                <p>{{ __('Sua resposta') }} · <x-question-option :question="$question" :option="$option" :index="$loop->index" :markdown="$markdown" :prompt-url="$promptUrl" /></p>
            @endif
            @if ($option['correct'])
                <p class="success">{{ __('Alternativa correta') }} · <x-question-option :question="$question" :option="$option" :index="$loop->index" :markdown="$markdown" :prompt-url="$promptUrl" /></p>
            @endif
        @endforeach
    </div>
    @if ($feedbackKind !== 'official_key')
        <section class="feedback-detail">
            <h2>{{ $feedbackKind === 'official_comment' ? __('Comentário oficial') : __('Por que essa é a resposta?') }}</h2>
            <div class="markdown">{{ $markdown->render($question['explanation'], $feedbackUrl, images: $question['feedback_images']) }}</div>
        </section>
    @endif
    @if ($feedbackKind === 'analysis')
        <section class="feedback-detail">
            <h2>{{ __('Análise das alternativas') }}</h2>
            <ul class="answers">
                @foreach ($question['options'] as $option)
                    <li><strong>{{ $markdown->render($option['text'], $promptUrl, inline: true, images: $question['prompt_images']) }}</strong> · {{ $markdown->render($option['explanation'], $feedbackUrl, inline: true, images: $question['feedback_images']) }}</li>
                @endforeach
            </ul>
        </section>
    @endif
    @if ($showPrompt || ($question['edition'] ?? null) !== $question['reference_title'] || $feedbackKind === 'analysis')
        <p class="hint">
            @if ($feedbackKind === 'official_key'){{ __('Gabarito oficial') }} · @endif
            {{ $question['reference_title'] }} · {{ $question['reference_locator'] }}
            @if ($feedbackKind === 'analysis') · {{ __('Revisão :number', ['number' => $question['revision']]) }}@endif
        </p>
    @endif
    @isset($question['official_key_url'])
        <a class="text-link" href="{{ $question['official_key_url'] }}" target="_blank" rel="noopener noreferrer">{{ __('Consultar gabarito da banca') }}</a>
    @endisset
    <x-question-credits :show-attribution="$showPrompt || !isset($question['edition'])" :question="$question" :prompt-url="$promptUrl" />
</div>
