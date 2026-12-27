<x-layout :title="__('Desempenho')">
    <section class="editor" aria-labelledby="performance-title">
        <header><h1 id="performance-title">{{ __('Desempenho') }}</h1></header>
        <x-personal-study-nav />
        <x-editorial-errors />
        <section class="editor-card performance-indicator performance-first">
            <h2>{{ __('Resumo do período') }}</h2>
            <p class="hint">{{ __('De :from a :through', ['from' => \Carbon\CarbonImmutable::parse($from)->format('d/m/Y'), 'through' => \Carbon\CarbonImmutable::parse($through)->format('d/m/Y')]) }}</p>
            @if ($summary['total'] > 0)
                <p><strong>{{ number_format($summary['correct'] / $summary['total'] * 100, 1, ',', '.') }}%</strong> · {{ __(':correct de :total respostas corretas', $summary) }}</p>
            @else
                <p>{{ __('Sem respostas avaliáveis no período.') }}</p>
            @endif
            @if ($summary['blank'] > 0)<p class="hint">{{ __(':count em branco', ['count' => $summary['blank']]) }}</p>@endif
            <details class="extra-options">
                <summary>{{ __('Alterar período') }}</summary>
                <form class="catalog-filters disclosure-body" method="get" action="{{ route('study.performance') }}">
                    <div class="catalog-filter-grid">
                        <div class="field"><label for="from">{{ __('De') }}</label><input id="from" name="from" type="date" value="{{ $from }}" required></div>
                        <div class="field"><label for="through">{{ __('Até') }}</label><input id="through" name="through" type="date" value="{{ $through }}" required></div>
                    </div>
                    <div class="catalog-actions"><button type="submit" class="button">{{ __('Aplicar período') }}</button></div>
                </form>
            </details>
        </section>
        @foreach (['first' => $first, 'overall' => $overall] as $indicator => $subjects)
            <section @class(['editor-card performance-indicator', 'performance-first' => $indicator === 'first'])>
                @if ($indicator === 'first')
                    <h2>{{ __('Primeira resposta por questão') }}</h2>
                    <p class="hint">{{ __('Conta a primeira tentativa respondida registrada para cada questão quando ela caiu no período selecionado.') }}</p>
                @else
                    <h2>{{ __('Todas as respostas') }}</h2>
                    <p class="hint">{{ __('Inclui novas tentativas da mesma questão no período.') }}</p>
                @endif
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
                        <li>
                            <p>{{ __('Sem dados neste período.') }}</p>
                            @if ($indicator === 'overall')
                                <a class="button secondary" href="{{ route('study.selection') }}">{{ __('Escolher um treino') }}</a>
                            @endif
                        </li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </section>
</x-layout>
