@props(['question', 'promptUrl' => null, 'showAttribution' => true])
@php($attribution = $showAttribution ? ($question['attribution'] ?? null) : null)
@if ($attribution || ($promptUrl && count($question['prompt_media'] ?? []) === 1))
    <div class="question-credits">
        @if ($attribution)
            <p class="hint">{{ $attribution }}</p>
        @endif
        @if ($promptUrl && count($question['prompt_media'] ?? []) === 1)
            <a href="{{ $promptUrl($question['prompt_media'][0]) }}" class="text-link" target="_blank" rel="noopener noreferrer">{{ __('Ampliar imagem') }}</a>
        @endif
    </div>
@endif
@foreach (array_unique([...($question['prompt_credits'] ?? []), ...($question['feedback_credits'] ?? [])]) as $credit)
    @continue($credit === ($question['attribution'] ?? '').' · '.($question['reference_locator'] ?? ''))
    <p class="hint">{{ __('Imagem de :credit', ['credit' => $credit]) }}</p>
@endforeach
