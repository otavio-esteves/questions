@props(['question', 'label' => null, 'filters' => []])

<form method="post" action="{{ route('practice.start') }}">
    <x-study-start />
    <input type="hidden" name="question" value="{{ $question }}">
    @foreach ($filters as $field => $value)
        <input name="{{ $field }}" type="hidden" value="{{ $value }}">
    @endforeach
    <button class="button secondary" type="submit" {{ $attributes }}>
        {{ $label ?? __('Praticar esta questão') }}
        <span class="choice-arrow" aria-hidden="true">→</span>
    </button>
</form>
