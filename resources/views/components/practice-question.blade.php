@props(['question', 'label' => null])

<form method="post" action="{{ route('practice.start') }}">
    @csrf
    <input type="hidden" name="question" value="{{ $question }}">
    <button class="button secondary" type="submit">{{ $label ?? __('Praticar questão') }}</button>
</form>
