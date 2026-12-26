<x-layout :title="__('Sessões em andamento')" :back="route('study.selection')">
    <section class="editor" aria-labelledby="sessions-heading">
        <h1 id="sessions-heading">{{ __('Sessões em andamento') }}</h1>
        <x-editorial-errors />
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        <ul class="catalog-list">
            @forelse ($sessions as $session)
                <li>
                    <p><strong>{{ $session->mode === 'review' ? __('Revisão') : __('Treino') }}</strong> · {{ __('Questão :position de :total', ['position' => $session->cursor, 'total' => $session->item_count]) }}</p>
                    <time class="hint" datetime="{{ $session->started_at->toIso8601String() }}">{{ $session->started_at->setTimezone(auth()->user()?->timezone ?? 'America/Sao_Paulo')->format('d/m/Y H:i') }}</time>
                    <div class="actions">
                        <a class="button" href="{{ route('practice.show', $session->public_id) }}">{{ __('Retomar sessão') }}</a>
                        <form method="post" action="{{ route('practice.abandon', $session->public_id) }}">
                            @csrf
                            <button class="button secondary" type="submit">{{ __('Encerrar sessão') }}</button>
                        </form>
                    </div>
                </li>
            @empty
                <li>
                    <p>{{ __('Nenhuma sessão em andamento.') }}</p>
                    <a class="button" href="{{ route('study.selection') }}">{{ __('Escolher atividade') }}</a>
                </li>
            @endforelse
        </ul>
    </section>
</x-layout>
