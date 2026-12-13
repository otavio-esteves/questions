<x-layout :title="__('Revisões')">
    <section class="editor" aria-labelledby="review-title">
        <header><h1 id="review-title">{{ __('Revisões') }}</h1></header>
        <x-editorial-errors />
        @if ($recalculating)
            <p class="hint" role="status">{{ __('Estamos recalculando parte da sua agenda. Atualize a página para continuar.') }}</p>
        @endif
        @if ($due !== [])
            <form method="post" action="{{ route('review.start') }}" class="catalog-actions">
                @csrf
                <button type="submit" class="button">{{ __('Começar revisão') }}</button>
            </form>
        @endif
        <ul class="catalog-list">
            @forelse ($cards as $card)
                <li>
                    <p>{{ \Illuminate\Support\Str::limit($card->prompt, 280) }}</p>
                    <p class="hint">
                        @if ($card->suspended_at)
                            {{ __('Suspensa') }}
                        @else
                            {{ __('Revisar a partir de :date', ['date' => \Carbon\CarbonImmutable::parse($card->due_at)->setTimezone(auth()->user()->timezone)->format('d/m/Y H:i')]) }}
                        @endif
                    </p>
                    <form method="post" action="{{ route($card->suspended_at ? 'review.reactivate' : 'review.suspend', $card->public_id) }}">
                        @csrf
                        <button type="submit" class="button secondary">{{ $card->suspended_at ? __('Reativar revisão') : __('Suspender revisão') }}</button>
                    </form>
                </li>
            @empty
                <li>{{ __('As revisões aparecem depois que você responde a questões disponíveis.') }}</li>
            @endforelse
        </ul>
        <x-page-nav :page="$cards" />
    </section>
</x-layout>
