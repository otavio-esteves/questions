@props(['question', 'option', 'index', 'markdown', 'promptUrl'])
@php($showLetter = ($question['feedback_kind'] ?? null) === 'official_key' && $question['type'] === 'single_choice' && !str_starts_with($option['text'], 'Alternativa '))
@if ($showLetter)
    <span class="option-letter">{{ chr(65 + $index) }}</span>
@elseif (str_contains($option['text'], '$'))
    <span class="sr-only">{{ __('Alternativa :letter', ['letter' => chr(65 + $index)]) }}</span>
@endif
<span class="option-content">{{ $markdown->render($option['text'], $promptUrl, inline: true, images: $question['prompt_images']) }}</span>
