<x-layout :title="$title" :back="\App\Study\StudyPaths::back($context)" mode="selection">
    <section class="screen selection reveal" aria-labelledby="activity-heading">
        <header class="lead">
            <p class="hint">{{ $subtitle }}</p>
            <h1 id="activity-heading" tabindex="-1">{{ $title }}</h1>
            @if ($count > 0)
                <p class="hint">{{ trans_choice(':count questão de prática|:count questões de prática', $count) }}</p>
            @endif
        </header>
        @if ($count > 0)
            <div class="choice-list">
                @unless ($isInterview)
                    <a class="choice" href="{{ route('exam.index', $filters + $context) }}">
                        <span class="choice-copy">
                            <strong>{{ __('Montar simulado') }}</strong>
                            <span class="hint">{{ auth()->user()?->hasVerifiedEmail() ? __('Escolha a quantidade e o tempo') : __('Disponível com uma conta verificada') }}</span>
                        </span>
                        <span class="choice-arrow" aria-hidden="true">→</span>
                    </a>
                @endunless
                <form method="post" action="{{ route('practice.start') }}">
                    @csrf
                    @foreach ($filters + $context as $field => $value)
                        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                    @endforeach
                    <button class="choice" type="submit">
                        <span class="choice-copy"><strong>{{ __('Começar treino') }}</strong><span class="hint">{{ __('Receba a correção após cada resposta') }}</span></span>
                        <span class="choice-arrow" aria-hidden="true">→</span>
                    </button>
                </form>
            </div>
        @else
            <p class="section hint">{{ __('Nenhuma questão disponível para esta atividade.') }}</p>
        @endif
    </section>
</x-layout>
