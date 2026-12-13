<x-layout mode="home">
    <section class="screen entry-screen reveal" aria-labelledby="inicio">
        <header class="lead">
            <h1 id="inicio">{{ __('Estude no seu ritmo.') }}</h1>
            <p class="hint"><span>{{ __('Pratique as questões,') }}</span> <span>{{ __('entenda as respostas.') }}</span> <span>{{ __('Crie conhecimento.') }}</span></p>
        </header>
        <a id="start-study" class="button entry-start" href="{{ route('study.selection') }}">{{ __('Começar a estudar') }} <span class="entry-arrow" aria-hidden="true">→</span></a>
    </section>
</x-layout>
