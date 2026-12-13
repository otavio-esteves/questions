<x-layout :title="__('Denúncias')">
    <section class="editor" aria-labelledby="reports-title">
        <header>
            <a class="text-link" href="{{ route('editorial.index') }}">{{ __('Voltar ao editorial') }}</a>
            <h1 id="reports-title">{{ __('Denúncias') }}</h1>
        </header>
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <x-editorial-errors />
        <ul class="catalog-list">
            @forelse ($reports as $report)
                <li>
                    <h2>{{ __('reports.'.$report->category) }} · {{ __('Revisão :number', ['number' => $report->revision?->revision_no]) }}</h2>
                    @if (($description = $report->descriptionForTriage()) !== null)
                        <p>{{ $description }}</p>
                        <form method="post" action="{{ route('editorial.reports.redact', $report) }}">
                            @csrf
                            @method('DELETE')
                            <p class="hint">{{ __('Remova o texto quando contiver dados pessoais ou quando já não for necessário para a triagem. A remoção é definitiva.') }}</p>
                            <button type="submit" class="button secondary">{{ __('Remover texto da denúncia') }}</button>
                        </form>
                    @else
                        <p class="hint">{{ __('Texto da denúncia indisponível.') }}</p>
                    @endif
                    @if ($report->status === 'open')
                        <form class="editor-form" method="post" action="{{ route('editorial.reports.resolve', $report) }}">
                            @csrf
                            <div class="field">
                                <label for="resolution-{{ $report->id }}">{{ __('Resolução') }}</label>
                                <p class="hint" id="resolution-help-{{ $report->id }}">{{ __('Registre a decisão sem copiar dados pessoais.') }}</p>
                                <textarea id="resolution-{{ $report->id }}" name="resolution" rows="3" maxlength="2000" aria-describedby="resolution-help-{{ $report->id }}" required></textarea>
                            </div>
                            <button type="submit" class="button secondary">{{ __('Concluir triagem') }}</button>
                        </form>
                    @else
                        <p class="hint">{{ __('Resolvida') }} · {{ $report->resolution }}</p>
                    @endif
                </li>
            @empty
                <li>{{ __('Nenhuma denúncia registrada.') }}</li>
            @endforelse
        </ul>
        <x-page-nav :page="$reports" />
    </section>
</x-layout>
