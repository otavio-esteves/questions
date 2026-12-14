<x-layout :title="__('Caderno de erros')">
    <section class="editor" aria-labelledby="errors-title">
        <header><h1 id="errors-title">{{ __('Caderno de erros') }}</h1></header>
        <x-personal-study-nav />
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <ul class="catalog-list">
            @forelse ($entries as $entry)
                <li>
                    <p>{{ \Illuminate\Support\Str::limit($entry->prompt, 280) }}</p>
                    <p class="hint">{{ trans_choice(':count erro registrado|:count erros registrados', $entry->error_count) }}
                        · {{ $entry->status === 'resolved' ? __('Resolvida') : __('A revisar') }}</p>
                    <div class="actions record-actions">
                        @if ($entry->can_practice)
                            <x-practice-question :question="$entry->question_id" :label="__('Praticar versão atual')" />
                        @endif
                        @if ($entry->status === 'open')
                            <form method="post" action="{{ route('study.errors.resolve', $entry->question_id) }}">
                                @csrf
                                <button class="button ghost" type="submit">{{ __('Marcar como resolvida') }}</button>
                            </form>
                        @endif
                    </div>
                </li>
            @empty
                <li>
                    <p>{{ __('Nenhum erro registrado em questões disponíveis.') }}</p>
                    <a class="button secondary" href="{{ route('study.selection') }}">{{ __('Escolher um treino') }}</a>
                </li>
            @endforelse
        </ul>
        <x-page-nav :page="$entries" />
    </section>
</x-layout>
