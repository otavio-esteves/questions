<x-layout :title="$title" :back="$back" mode="selection">
    <section class="screen selection reveal" aria-labelledby="selection-heading">
        <header class="lead">
            <h1 id="selection-heading" tabindex="-1">{{ $title }}</h1>
            @isset($subtitle)<p class="hint">{{ $subtitle }}</p>@endisset
        </header>
        <div class="choice-list">
            @foreach ($choices as $choice)
                @if ($choice['practice'] ?? null)
                    <form method="post" action="{{ route('practice.start') }}">
                        @csrf
                        @foreach ($choice['practice'] as $field => $value)
                            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                        @endforeach
                        <button id="choice-{{ $choice['key'] }}" class="choice" type="submit"><x-choice-copy :choice="$choice" /></button>
                    </form>
                @elseif ($choice['url'])
                    <a id="choice-{{ $choice['key'] }}" class="choice" href="{{ $choice['url'] }}">
                        <x-choice-copy :choice="$choice" />
                    </a>
                @else
                    <div class="choice choice-unavailable">
                        <x-choice-copy :choice="$choice" :arrow="false" />
                    </div>
                @endif
            @endforeach
        </div>
        @if ($catalogLink ?? false)
            <div class="actions"><a class="button ghost" href="{{ route('catalog.index') }}">{{ __('Explorar catálogo') }}</a></div>
        @endif
    </section>
</x-layout>
