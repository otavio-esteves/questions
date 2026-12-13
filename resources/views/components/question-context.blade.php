@props(['title', 'position', 'total'])

<div class="question-top">
    <p class="question-meta hint">
        <span>{{ $title }}</span>
        <span data-question-position="{{ $position }}">{{ __('Questão :index de :total', ['index' => $position, 'total' => $total]) }}</span>
    </p>
    {{ $slot }}
</div>
<div class="progress">
    <progress value="{{ $position }}" max="{{ $total }}" aria-label="{{ __('Progresso das questões') }}"></progress>
</div>
