@props(['title' => null, 'back' => null, 'mode' => null])

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | Questions' : 'Questions' }}</title>
    @vite(['resources/css/app.css', 'resources/js/interface.js'])
</head>
<body @class(['home' => $mode === 'home', 'selection-mode' => $mode === 'selection', 'study-mode' => $mode === 'study', 'account-mode' => $mode === 'account'])>
    <a class="skip-link" href="#conteudo">{{ __('Pular para o conteúdo') }}</a>
    <header class="site-header">
        <div class="page-width header-inner">
            @if (request()->routeIs('home'))
                <span class="brand">Questions</span>
                @guest
                    <nav class="account-nav" aria-label="{{ __('Acesso à conta') }}">
                        <a class="button header-action" href="{{ route('login') }}">{{ __('Fazer login') }}</a>
                        <a class="button header-action register-action" href="{{ route('register') }}">{{ __('Criar conta') }}</a>
                    </nav>
                @endguest
            @endif

            @if (! request()->routeIs('home') || auth()->check())
                @php
                    $displayName = auth()->user()?->name ?? __('Visitante');
                @endphp
                <details class="profile">
                    <summary class="profile-trigger">
                        <span class="profile-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($displayName, 0, 1)) }}</span>
                        <span class="profile-name">{{ $displayName }}</span>
                        <span class="profile-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="profile-options">
                        @auth
                            <a class="nav-link" href="{{ route('account') }}">{{ __('Minha conta') }}</a>
                            <a class="nav-link" href="{{ route('account.settings') }}">{{ __('Configurações') }}</a>
                            @if (auth()->user()->hasVerifiedEmail())
                                <a class="nav-link" href="{{ route('study.history') }}">{{ __('Histórico') }}</a>
                                <a class="nav-link" href="{{ route('study.bookmarks') }}">{{ __('Favoritos') }}</a>
                                <a class="nav-link" href="{{ route('study.errors') }}">{{ __('Caderno de erros') }}</a>
                                <a class="nav-link" href="{{ route('exam.index') }}">{{ __('Simulados') }}</a>
                                <a class="nav-link" href="{{ route('review.index') }}">{{ __('Revisões') }}</a>
                                <a class="nav-link" href="{{ route('study.performance') }}">{{ __('Desempenho') }}</a>
                            @endif
                            @if (\App\Http\Middleware\EditorialLaboratory::enabled())
                                @can('viewAny', \App\Models\QuestionRevision::class)
                                    <a class="nav-link" href="{{ route('editorial.index') }}">{{ __('Editorial') }}</a>
                                @endcan
                                @can('viewAny', \App\Models\QuestionReport::class)
                                    <a class="nav-link" href="{{ route('editorial.reports') }}">{{ __('Denúncias') }}</a>
                                @endcan
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="nav-link" type="submit">{{ __('Sair da conta') }}</button>
                            </form>
                        @else
                            <a class="nav-link" href="{{ route('login') }}">{{ __('Fazer login') }}</a>
                            <a class="nav-link" href="{{ route('register') }}">{{ __('Criar conta') }}</a>
                        @endauth
                    </div>
                </details>
            @endif

            @php
                $back ??= match (true) {
                    request()->routeIs('catalog.index') => route('study.selection'),
                    request()->routeIs('editorial.index') => route('home'),
                    default => null,
                };
            @endphp
            @if ($back)
                <a class="button header-action header-back" href="{{ $back }}"><span aria-hidden="true">←</span> {{ __('Voltar') }}</a>
            @endif
        </div>
    </header>
    <main id="conteudo" class="page-width content" tabindex="-1">
        {{ $slot }}
    </main>
</body>
</html>
