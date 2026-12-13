@props(['sessionId', 'title'])

@if (session('study_entrance') === $sessionId)
    <dialog class="study-entrance" data-study-entrance aria-labelledby="study-entrance-title">
        <div class="screen countdown">
            <header class="lead"><h1 id="study-entrance-title">{{ $title }}</h1></header>
            <div class="study-spinner" aria-hidden="true"></div>
            <p class="hint" role="status">{{ __('Iniciando atividade…') }}</p>
            <form method="dialog">
                <button class="button secondary" type="submit" autofocus>{{ __('Pular') }}</button>
            </form>
        </div>
    </dialog>
@endif
