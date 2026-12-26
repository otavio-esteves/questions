<x-layout :title="__('Favoritos')">
    <section class="editor" aria-labelledby="bookmarks-title">
        <header><h1 id="bookmarks-title">{{ __('Favoritos') }}</h1></header>
        <x-personal-study-nav />
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <ul class="catalog-list">
            @forelse ($entries as $entry)
                <li>
                    <p>{{ $entry->prompt === null ? __('Questão indisponível') : \Illuminate\Support\Str::limit($entry->prompt, 280) }}</p>
                    <div class="actions record-actions">
                        @if ($entry->prompt !== null && $entry->can_practice)
                            <x-practice-question :question="$entry->question_id" />
                        @endif
                        <form method="post" action="{{ route('study.bookmarks.destroy', $entry->question_id) }}">
                            @csrf
                            @method('DELETE')
                            <button class="nav-link" type="submit">{{ __('Remover dos favoritos') }}</button>
                        </form>
                    </div>
                </li>
            @empty
                <li>
                    <p>{{ __('Nenhuma questão salva nos favoritos.') }}</p>
                    <a class="button secondary" href="{{ route('study.selection') }}">{{ __('Escolher um treino') }}</a>
                </li>
            @endforelse
        </ul>
        <x-page-nav :page="$entries" />
    </section>
</x-layout>
