@props(['title', 'position', 'total', 'locator' => null, 'paper' => null, 'exam' => false])

<div class="question-top">
    <p class="question-meta hint">
        <span>{{ $title }}</span>
        @if ($paper)<span>{{ $paper }}</span>@endif
        @if ($locator)<span>{{ $locator }}</span>@endif
        @unless ($exam)
            <span data-question-position="{{ $position }}" @class(['sr-only' => $total === 1 && ($locator || $paper)])>{{ __('Questão :index de :total', ['index' => $position, 'total' => $total]) }}</span>
        @endunless
    </p>
    @unless ($exam){{ $slot }}@endunless
</div>
@if ($exam)
    <div class="exam-bar">
        <div class="question-top">
            <span data-question-position="{{ $position }}">{{ __('Questão :index de :total', ['index' => $position, 'total' => $total]) }}</span>
            {{ $slot }}
        </div>
        {{ $status }}
    </div>
@endif
@if ($total > 1)
    <div class="progress">
        <progress value="{{ $position }}" max="{{ $total }}" aria-label="{{ __('Progresso das questões') }}"></progress>
    </div>
@endif
