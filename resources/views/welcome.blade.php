<x-layout mode="home">
    <section class="entry-screen" aria-labelledby="inicio">
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        <header class="lead">
            <h1 id="inicio">{{ __('Estude no seu ritmo.') }}</h1>
            @if (config('questions.preview_papers'))
                <p>{{ __('Resolva provas do ENEM, da OAB e de concursos ou pratique questões da CNH com correção no Questions.') }}</p>
            @elseif (config('questions.public_preview'))
                <p>{{ __('Responda às questões fictícias e confira cada resposta no Questions.') }}</p>
            @else
                <p>{{ __('Pratique questões e entenda o raciocínio por trás de cada resposta.') }}</p>
            @endif
        </header>
        <div class="entry-actions">
            <a id="start-study" class="button entry-start" href="{{ config('questions.public_preview') && ! config('questions.preview_papers') ? route('catalog.index').'#catalog-results' : route('study.selection') }}">
                {{ __('Começar a estudar') }} <span class="choice-arrow" aria-hidden="true">→</span>
            </a>
            @if (config('questions.preview_papers'))
                <a class="button ghost entry-catalog" href="{{ route('catalog.index') }}">{{ __('Explorar questões') }}</a>
            @elseif (config('questions.public_preview'))
                <a class="button ghost entry-catalog" href="{{ route('study.selection') }}">{{ __('Escolher área de estudo') }}</a>
            @else
                <a class="button ghost entry-catalog" href="{{ route('catalog.index') }}">{{ __('Explorar catálogo') }}</a>
            @endif
        </div>
    </section>
</x-layout>
