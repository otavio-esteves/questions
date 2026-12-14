<x-layout :title="__('Denunciar questão')">
    <section class="editor catalog" aria-labelledby="report-title">
        <header>
            <a class="text-link" href="{{ $back ?? route('catalog.index') }}">{{ isset($back) ? __('Voltar à sessão') : __('Voltar ao catálogo') }}</a>
            <h1 id="report-title">{{ __('Denunciar questão') }}</h1>
            <p>{{ $item['prompt'] }}</p>
        </header>
        <x-editorial-errors />
        <form class="editor-form" method="post" action="{{ $action ?? route('catalog.report.store', ['question' => $item['id']]) }}">
            @csrf
            <input type="hidden" name="revision" value="{{ $item['revision'] }}">
            <div class="field">
                <label for="category">{{ __('Categoria') }}</label>
                <select id="category" name="category" required>
                    @foreach (\App\Models\QuestionReport::CATEGORIES as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ __('reports.'.$category) }}</option>
                    @endforeach
                </select>
            </div>
            <x-editorial-field name="description" :label="__('O que precisa ser verificado?')" multiline maxlength="2000" required />
            <div class="catalog-actions"><button class="button" type="submit">{{ __('Enviar denúncia') }}</button></div>
        </form>
    </section>
</x-layout>
