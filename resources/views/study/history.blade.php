<x-layout :title="__('Histórico')">
    <section class="editor" aria-labelledby="history-title">
        <header>
            <h1 id="history-title">{{ __('Histórico') }}</h1>
        </header>
        <x-personal-study-nav />
        <x-editorial-errors />
        <details class="extra-options">
            <summary>
                {{ __('Filtrar histórico') }}
                @if (request()->filled('outcome'))
                    · {{ __('study.history_filters.'.request('outcome')) }}
                @endif
                @if (request()->filled('from') || request()->filled('through'))
                    · {{ __('Período selecionado') }}
                @endif
            </summary>
            <form class="catalog-filters disclosure-body" method="get" action="{{ route('study.history') }}">
                <div class="catalog-filter-grid">
                    <div class="field">
                        <label for="outcome">{{ __('Resultado registrado') }}</label>
                        <select name="outcome" id="outcome">
                            <option value="">{{ __('Todos') }}</option>
                            @foreach (['correct', 'incorrect', 'selected_incorrect', 'unknown', 'blank', 'invalid'] as $outcome)
                                <option value="{{ $outcome }}" @selected(request('outcome') === $outcome)>{{ __('study.history_filters.'.$outcome) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field"><label for="from">{{ __('De') }}</label><input id="from" name="from" type="date" value="{{ request('from') }}"></div>
                    <div class="field"><label for="through">{{ __('Até') }}</label><input id="through" name="through" type="date" value="{{ request('through') }}"></div>
                </div>
                <div class="catalog-actions">
                    <button class="button" type="submit">{{ __('Aplicar filtros') }}</button>
                    <a class="button secondary" href="{{ route('study.history') }}">{{ __('Limpar filtros') }}</a>
                </div>
            </form>
        </details>
        <ul class="catalog-list">
            @forelse ($entries as $entry)
                <li>
                    <p>{{ $entry->prompt === null ? __('Questão indisponível') : \Illuminate\Support\Str::limit($entry->prompt, 280) }}</p>
                    <p class="hint">
                        {{ __('study.'.($entry->kind === 'unknown' && $entry->outcome === 'incorrect' ? 'unknown' : $entry->outcome)) }} · {{ __('Revisão :number', ['number' => $entry->revision_no]) }}
                        · <time datetime="{{ \Carbon\CarbonImmutable::parse($entry->effective_at)->toIso8601String() }}">{{ \Carbon\CarbonImmutable::parse($entry->effective_at)->setTimezone(auth()->user()->timezone)->format('d/m/Y H:i') }}</time>
                    </p>
                    @if ($entry->annulled)
                        <p class="hint">{{ __('Revisão anulada') }}</p>
                    @endif
                    @if ($entry->prompt !== null && $entry->can_practice)
                        <x-practice-question :question="$entry->question_id" :label="__('Praticar versão atual')" />
                    @endif
                </li>
            @empty
                <li>
                    <p>{{ __('Nenhuma tentativa registrada para este filtro.') }}</p>
                    <div class="actions"><a class="button secondary" href="{{ route('study.selection') }}">{{ __('Escolher um treino') }}</a></div>
                </li>
            @endforelse
        </ul>
        <x-page-nav :page="$entries" />
    </section>
</x-layout>
