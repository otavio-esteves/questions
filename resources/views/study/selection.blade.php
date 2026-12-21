<x-layout :title="$title" :back="$back" mode="selection">
    <section class="screen selection" aria-labelledby="selection-heading">
        <header class="lead">
            <h1 id="selection-heading" tabindex="-1">{{ $title }}</h1>
            @isset($subtitle)<p class="hint">{{ $subtitle }}</p>@endisset
        </header>

        @if (isset($resume) || ($hasDue ?? false))
            <div class="study-resume">
                @isset($resume)
                    <div>
                        <p class="hint">{{ __('Questão :index de :total', ['index' => $resume->cursor, 'total' => $resume->item_count]) }}</p>
                        <a class="button" href="{{ route('practice.show', $resume->public_id) }}">{{ $resume->mode === 'review' ? __('Continuar revisão') : __('Continuar treino') }}</a>
                    </div>
                @endisset
                @if ($hasDue ?? false)
                    <form method="post" action="{{ route('review.start') }}">
                        @csrf
                        <button class="button secondary" type="submit">{{ __('Revisar agora') }}</button>
                    </form>
                @endif
            </div>
        @endif

        <ul class="choice-list">
            @if ($catalogLink ?? false)
                <li>
                    <a class="choice" href="{{ route('paper.index') }}">
                        <x-choice-copy :choice="['title' => __('Provas e simulados'), 'description' => __('Leia e responda às questões por edição no Questions')]" />
                    </a>
                </li>
            @endif
            @foreach ($choices as $choice)
                <li>
                    @if ($choice['url'])
                        <a id="choice-{{ $choice['key'] }}" class="choice" href="{{ $choice['url'] }}">
                            <x-choice-copy :choice="$choice" />
                        </a>
                    @else
                        <div class="choice choice-unavailable">
                            <x-choice-copy :choice="$choice" :arrow="false" />
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($catalogLink ?? false)
            <div class="actions"><a class="button secondary" href="{{ route('catalog.index') }}">{{ __('Explorar catálogo') }}</a></div>
        @endif
    </section>
</x-layout>
