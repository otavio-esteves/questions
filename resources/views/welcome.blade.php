<x-layout mode="home">
    <section class="entry-screen" aria-labelledby="inicio">
        <header class="lead">
            <h1 id="inicio">{{ __('Estude no seu ritmo.') }}</h1>
            <p>{{ __('Pratique questões e entenda o raciocínio por trás de cada resposta.') }}</p>
        </header>
        <div class="entry-actions">
            <a id="start-study" class="button entry-start" href="{{ route('study.selection') }}">
                {{ __('Começar a estudar') }} <span class="choice-arrow" aria-hidden="true">→</span>
            </a>
            <a class="button ghost entry-catalog" href="{{ route('catalog.index') }}">{{ __('Explorar catálogo') }}</a>
        </div>
    </section>
</x-layout>
