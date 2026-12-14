<nav class="personal-nav" aria-label="{{ __('Área de estudo') }}">
    @foreach ([
        'study.history' => __('Histórico'),
        'study.bookmarks' => __('Favoritos'),
        'study.errors' => __('Caderno de erros'),
        'review.index' => __('Revisões'),
        'exam.index' => __('Simulados'),
        'study.performance' => __('Desempenho'),
    ] as $route => $label)
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
