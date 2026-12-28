<x-layout :title="__('Meus dados')">
    <section class="editor" aria-labelledby="privacy-title">
        <header>
            <a class="text-link" href="{{ route('account') }}">{{ __('Voltar à conta') }}</a>
            <h1 id="privacy-title">{{ __('Meus dados') }}</h1>
        </header>
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        <x-editorial-errors />
        @unless (config('questions.public_preview'))
        <section class="editor-form">
            <h2>{{ __('Exportar dados da conta') }}</h2>
            <form method="post" action="{{ route('privacy.export') }}">
                @csrf
                <button class="button" type="submit">{{ __('Solicitar arquivo JSON') }}</button>
            </form>
            <ul class="catalog-list">
                @forelse ($exports as $export)
                    <li>
                        @if ($export->status === 'ready' && $export->expires_at->isFuture())
                            <a class="text-link" href="{{ route('privacy.download', $export->public_id) }}">{{ __('Baixar meus dados') }}</a>
                            <p class="hint">{{ __('Disponível por até 24 horas após o pedido.') }}</p>
                            @if ($export->format_version < \App\Models\DataExport::FORMAT_VERSION)
                                <p class="hint">{{ __('Arquivo em formato anterior. Solicite um novo para incluir sessões e resultados dos simulados.') }}</p>
                            @endif
                        @elseif ($export->status === 'pending' && $export->expires_at->isFuture())
                            <p>{{ __('Arquivo em preparação. Volte a esta página mais tarde.') }}</p>
                        @elseif ($export->status === 'failed')
                            <p>{{ __('A exportação falhou. Use o botão acima para solicitar um novo arquivo.') }}</p>
                        @else
                            <p>{{ __('Arquivo indisponível') }}</p>
                        @endif
                    </li>
                @empty
                    <li>{{ __('Nenhum arquivo solicitado.') }}</li>
                @endforelse
            </ul>
            <x-page-nav :page="$exports" />
        </section>
        @endunless
        <section class="editor-form">
            <h2>{{ __('Excluir conta e dados de estudo') }}</h2>
            <p>{{ __('A exclusão encerra as sessões e remove histórico, favoritos e revisões.') }}
                @unless (config('questions.public_preview'))
                    {{ __('Baixe os dados antes de confirmar se quiser guardá-los.') }}
                @endunless
            </p>
            <form class="editor-form" method="post" action="{{ route('privacy.erase') }}">
                @csrf
                <label class="check-row"><input type="checkbox" name="confirmed" value="1" required> {{ __('Confirmo a exclusão da minha conta.') }}</label>
                <button class="button secondary" type="submit">{{ __('Confirmar exclusão') }}</button>
            </form>
        </section>
    </section>
</x-layout>
