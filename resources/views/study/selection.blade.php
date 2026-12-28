<x-layout :title="$title" :back="$back" mode="selection">
    <section class="screen selection" aria-labelledby="selection-heading">
        @if (! empty($sessions))
            <x-active-sessions :sessions="$sessions" />
        @endif
        <header class="lead">
            <h1 id="selection-heading" tabindex="-1">{{ $title }}</h1>
            @isset($subtitle)<p class="hint">{{ $subtitle }}</p>@endisset
        </header>

        @if ($hasDue ?? false)
            <form method="post" action="{{ route('review.start') }}">
                <x-study-start />
                <button class="button secondary" type="submit">{{ __('Revisar agora') }}</button>
            </form>
        @endif

        @php($groups = ($byEdition ?? false) ? $choices->groupBy('edition') : [$choices])
        @foreach ($groups as $edition => $group)
            @if ($byEdition ?? false)
                <h2>{{ $edition ? __('Por edição') : __('Por área') }}</h2>
            @endif
            <ul class="choice-list">
                @foreach ($group as $choice)
                    <li>
                        @if ($choice['url'])
                            <a id="choice-{{ $choice['key'] }}" class="choice" href="{{ $choice['url'] }}">
                                <x-choice-copy :choice="$choice" />
                            </a>
                        @else
                            <div id="choice-{{ $choice['key'] }}" class="choice choice-unavailable">
                                <x-choice-copy :choice="$choice" :arrow="false" />
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endforeach
        @if (($catalogLink ?? false) && config('questions.public_preview') && ! config('questions.preview_papers'))
            <div class="actions study-options">
                <a class="button secondary" href="{{ route('paper.index') }}">{{ config('questions.public_preview') ? __('Provas') : __('Provas e simulados') }}</a>
                <a class="button secondary" href="{{ route('catalog.index') }}">{{ __('Explorar catálogo') }}</a>
            </div>
        @endif
    </section>
</x-layout>
