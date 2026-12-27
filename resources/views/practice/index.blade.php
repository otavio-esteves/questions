<x-layout :title="__('Sessões em andamento')" :back="route('study.selection')">
    <section class="editor" aria-labelledby="sessions-heading">
        <h1 id="sessions-heading">{{ __('Sessões em andamento') }}</h1>
        <x-editorial-errors />
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if (count($sessions))
            <x-active-sessions :sessions="$sessions" manage />
        @else
            <p>{{ __('Nenhuma sessão em andamento.') }}</p>
            <a class="button" href="{{ route('study.selection') }}">{{ __('Escolher atividade') }}</a>
        @endif
    </section>
</x-layout>
