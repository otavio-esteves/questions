<x-layout :title="__('Ajustar quantidade de questões')">
    <section class="editor" aria-labelledby="practice-count-title">
        <h1 id="practice-count-title">{{ __('Ajustar quantidade de questões') }}</h1>
        <p>{{ __('Você pediu :count questões.', ['count' => $requested]) }}
            {{ trans_choice('Há :count questão disponível com esses filtros.|Há :count questões disponíveis com esses filtros.', $available) }}</p>
        <form method="post" action="{{ route('practice.start') }}" class="actions">
            <x-study-start />
            @foreach ($fields as $field => $value)
                <input name="{{ $field }}" type="hidden" value="{{ $value }}">
            @endforeach
            <input name="count" type="hidden" value="{{ $available }}">
            <button type="submit" class="button">{{ trans_choice('Começar com :count questão|Começar com :count questões', $available) }}</button>
            <a class="button secondary" href="{{ route('catalog.index', $fields) }}">{{ __('Voltar ao catálogo') }}</a>
        </form>
    </section>
</x-layout>
