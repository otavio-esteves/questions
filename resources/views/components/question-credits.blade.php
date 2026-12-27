@props(['question', 'promptUrl' => null, 'showAttribution' => true])
@php($attribution = $showAttribution ? ($question['attribution'] ?? null) : null)
@php($images = $promptUrl ? ($question['prompt_media'] ?? []) : [])
@if ($attribution || $images)
    <div class="question-credits">
        @if ($attribution)
            <p class="hint">{{ $attribution }}</p>
        @endif
        @foreach ($images as $id)
            <a href="{{ $promptUrl($id, false) }}" class="text-link" target="_blank" rel="noopener noreferrer">{{ $loop->count === 1 ? __('Ampliar imagem') : __('Ampliar imagem :number', ['number' => $loop->iteration]) }}</a>
        @endforeach
    </div>
@endif
@foreach (array_unique([...($question['prompt_credits'] ?? []), ...($question['feedback_credits'] ?? [])]) as $credit)
    @continue($credit === ($question['attribution'] ?? '').' · '.($question['reference_locator'] ?? ''))
    <p class="hint">{{ __('Imagem de :credit', ['credit' => $credit]) }}</p>
@endforeach
