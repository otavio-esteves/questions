<x-layout :title="__('Revisões')">
    <section class="editor" aria-labelledby="review-title">
        <header><h1 id="review-title">{{ __('Revisões') }}</h1></header>
        <x-personal-study-nav />
        <x-editorial-errors />
        @if ($recalculating)
            <p class="hint" role="status">{{ __('Estamos recalculando parte da sua agenda. Atualize a página para consultar a contagem completa.') }}</p>
        @endif
        <div class="editor-card review-summary">
            <h2>{{ trans_choice('{0} Nenhuma revisão disponível agora|{1} :count questão para revisar agora|[2,*] :count questões para revisar agora', $availability['due']) }}</h2>
            @if ($availability['next'])
                <p>{{ __('Próxima revisão') }} · <time datetime="{{ $availability['next']->toIso8601String() }}">{{ $availability['next']->format('d/m/Y H:i') }}</time></p>
            @endif
            @if ($availability['due'] > 0)
                <form method="post" action="{{ route('review.start') }}" class="actions">
                    <x-study-start />
                    <button type="submit" class="button">{{ __('Começar revisão') }}</button>
                </form>
            @endif
        </div>
        <ul class="catalog-list">
            @forelse ($cards as $card)
                @php($dueAt = \Carbon\CarbonImmutable::parse($card->due_at)->setTimezone(auth()->user()->timezone))
                <li>
                    <p>{{ \Illuminate\Support\Str::limit($card->prompt, 280) }}</p>
                    <p class="hint">
                        @if ($card->suspended_at)
                            {{ __('Suspensa') }}
                        @elseif ($card->is_due)
                            {{ __('Disponível para revisar agora') }} · <time datetime="{{ $dueAt->toIso8601String() }}">{{ $dueAt->format('d/m/Y H:i') }}</time>
                        @else
                            {{ __('Agendada para') }} · <time datetime="{{ $dueAt->toIso8601String() }}">{{ $dueAt->format('d/m/Y H:i') }}</time>
                        @endif
                    </p>
                    <div class="actions record-actions">
                        @unless ($card->suspended_at)
                            <x-practice-question :question="$card->public_id" :label="$card->is_due ? __('Praticar esta questão') : __('Praticar antecipadamente')" />
                        @endunless
                        <form method="post" action="{{ route($card->suspended_at ? 'review.reactivate' : 'review.suspend', $card->public_id) }}">
                            @csrf
                            <button type="submit" class="button ghost">{{ $card->suspended_at ? __('Reativar revisão') : __('Suspender revisão') }}</button>
                        </form>
                    </div>
                </li>
            @empty
                <li>
                    <p>{{ __('As revisões aparecem depois que você responde a questões disponíveis.') }}</p>
                    <div class="actions"><a class="button secondary" href="{{ route('study.selection') }}">{{ __('Escolher um treino') }}</a></div>
                </li>
            @endforelse
        </ul>
        <x-page-nav :page="$cards" />
    </section>
</x-layout>
