<x-layout :title="__('Desempenho')">
    <section class="editor" aria-labelledby="performance-title">
        <header><h1 id="performance-title">{{ __('Desempenho') }}</h1></header>
        <x-editorial-errors />
        <form class="catalog-filters" method="get" action="{{ route('study.performance') }}">
            <div class="catalog-filter-grid">
                <div class="field"><label for="from">{{ __('De') }}</label><input id="from" name="from" type="date" value="{{ $from }}" required></div>
                <div class="field"><label for="through">{{ __('Até') }}</label><input id="through" name="through" type="date" value="{{ $through }}" required></div>
            </div>
            <div class="catalog-actions"><button type="submit" class="button">{{ __('Aplicar período') }}</button></div>
        </form>
        @foreach ([__('Primeira tentativa respondida registrada') => $first, __('Todas as tentativas respondidas') => $overall] as $label => $subjects)
            <section class="editor-form">
                <h2>{{ $label }}</h2>
                <ul class="catalog-list">
                    @forelse ($subjects as $subject)
                        <li>
                            <strong>{{ $subject->subject }}</strong>
                            @if ($subject->total > 0)
                                <p>{{ number_format($subject->correct / $subject->total * 100, 1, ',', '.') }}% · {{ __(':correct de :total respostas corretas', ['correct' => $subject->correct, 'total' => $subject->total]) }}</p>
                                <p class="hint">{{ __(':count “Não sei”', ['count' => $subject->unknown]) }}</p>
                                @if ($subject->questions < 5)<p class="hint">{{ __('Amostra pequena') }}</p>@endif
                            @else
                                <p>{{ __('Sem respostas avaliáveis no período.') }}</p>
                            @endif
                            @if ($subject->blank !== null)<p class="hint">{{ __(':count em branco', ['count' => $subject->blank]) }}</p>@endif
                        </li>
                    @empty
                        <li>{{ __('Sem dados neste período.') }}</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </section>
</x-layout>
