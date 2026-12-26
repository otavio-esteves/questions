@props(['title', 'position', 'total', 'locator' => null])

<div class="question-top">
    <p class="question-meta hint">
        <span>{{ $title }}</span>
        @if ($locator)<span>{{ $locator }}</span>@endif
        <span data-question-position="{{ $position }}" @class(['sr-only' => $total === 1 && $locator])>{{ __('Questão :index de :total', ['index' => $position, 'total' => $total]) }}</span>
    </p>
    {{ $slot }}
</div>
@if ($total > 1)
    <div class="progress">
        <progress value="{{ $position }}" max="{{ $total }}" aria-label="{{ __('Progresso das questões') }}"></progress>
    </div>
@endif
