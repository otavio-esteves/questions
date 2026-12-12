<x-layout :title="__('Editorial')">
    <section class="editor" aria-labelledby="editorial-heading">
        <header>
            <h1 id="editorial-heading">{{ __('Editorial') }}</h1>
            @can('create', \App\Models\QuestionRevision::class)
                <div><a class="button" href="{{ route('editorial.create') }}">{{ __('Nova questão') }}</a></div>
            @endcan
        </header>

        @if (session('status'))
            <p class="status" role="status">{{ session('status') }}</p>
        @endif

        <div class="editor-card">
            @if ($revisions->isEmpty())
                <p class="hint">{{ __('Nenhuma revisão disponível para sua conta.') }}</p>
            @else
                <ul class="editor-list">
                    @foreach ($revisions as $revision)
                        <li>
                            <a class="text-link" href="{{ route('editorial.show', $revision) }}">{{ \Illuminate\Support\Str::limit(strip_tags($revision->stem_md), 100) }}</a>
                            <p class="hint">{{ __('Revisão :number', ['number' => $revision->revision_no]) }} · {{ __('editorial.status.'.$revision->status) }}</p>
                        </li>
                    @endforeach
                </ul>
                @if ($revisions->hasPages())
                    <nav class="editor-actions" aria-label="{{ __('Paginação das revisões') }}">
                        @if ($revisions->previousPageUrl())
                            <a class="button secondary" href="{{ $revisions->previousPageUrl() }}">{{ __('Anterior') }}</a>
                        @endif
                        <p class="hint">{{ __('Página :page de :total', ['page' => $revisions->currentPage(), 'total' => $revisions->lastPage()]) }}</p>
                        @if ($revisions->nextPageUrl())
                            <a class="button secondary" href="{{ $revisions->nextPageUrl() }}">{{ __('Próxima') }}</a>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </section>
</x-layout>
