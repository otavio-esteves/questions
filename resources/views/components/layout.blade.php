@props(['title' => null, 'back' => null, 'backLabel' => null, 'mode' => null])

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
            @if ($mode === 'home')
                <span class="brand">Questions</span>
            @else
                <a class="brand" href="{{ route('home') }}">Questions</a>
            @endif
            @if ($mode !== 'home')
                <nav class="study-nav" aria-label="{{ __('Estudo') }}">
                    @php
                        $personalExams = request()->routeIs('exam.index') && !config('questions.public_preview') && !request()->hasAny(['exam', 'objetivo', 'catalog_page']);
                        $activityExam = request()->routeIs('exam.index') && request()->filled('objetivo');
                        $catalogExam = request()->routeIs('exam.index') && request()->filled('catalog_page');
                    @endphp
                    <a href="{{ route('study.selection') }}" @if (request()->routeIs('study.selection', 'study.activity') || $activityExam) aria-current="page" @endif>{{ __('Estudar') }}</a>
                    @if (!config('questions.public_preview') || config('questions.preview_papers'))
                        <a href="{{ route('paper.index') }}" @if (request()->routeIs('paper.*', 'exam.*') && !$personalExams && !$activityExam && !$catalogExam) aria-current="page" @endif>{{ __('Provas') }}<span class="sr-only"> {{ __('e simulados') }}</span></a>
                    @endif
                    <a href="{{ route('catalog.index') }}" @if (request()->routeIs('catalog.*') || $catalogExam) aria-current="page" @endif>{{ __('Questões') }}</a>
                    <a href="{{ route('practice.index') }}" @if (request()->routeIs('practice.*')) aria-current="page" @endif>{{ __('Sessões') }}</a>
                    @if (auth()->user()?->hasVerifiedEmail())
                        <a href="{{ route('study.history') }}" @if ($personalExams || request()->routeIs('study.history', 'study.bookmarks', 'study.errors', 'study.performance', 'review.*')) aria-current="page" @endif>{{ __('Meu estudo') }}</a>
                    @endif
                </nav>
            @endif
            @if (config('questions.public_preview') && !config('questions.preview_papers'))
                <span class="hint visitor-label">{{ __('Visitante') }}</span>
            @elseif ($mode === 'home' && auth()->guest())
                <nav class="account-nav" aria-label="{{ __('Acesso à conta') }}">
                    <a class="button compact-button login-link" href="{{ route('login') }}">{{ __('Fazer login') }}</a>
                    <a class="button compact-button register-link" href="{{ route('register') }}">{{ __('Criar conta') }}</a>
                </nav>
            @else
                @php($displayName = auth()->user()?->name ?? __('Visitante'))
                <details class="profile popover" x-data="popover" x-on:click.outside="close()" x-on:keydown.escape="escape($event)" x-on:focusout="leave($event)">
                    <summary class="profile-trigger">
                        <span class="profile-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($displayName, 0, 1)) }}</span>
                        <span class="profile-name">{{ $displayName }}</span>
                        <span class="profile-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="profile-options popover-options">
                        @auth
                            <a class="nav-link" href="{{ route('account') }}">{{ __('Minha conta') }}</a>
                            @if (auth()->user()->hasVerifiedEmail())
                                <a class="nav-link" href="{{ route('account.settings') }}">{{ __('Configurações') }}</a>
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
        </div>
    </header>
    <main id="conteudo" class="page-width content" tabindex="-1">
        @php($back ??= request()->routeIs('editorial.index') ? route('home') : null)
        @if ($back)
            <div class="context-back">
                <a class="button compact-button back-link" href="{{ $back }}"><span aria-hidden="true">←</span> {{ $backLabel ?? __('Voltar') }}</a>
            </div>
        @endif
        {{ $slot }}
    </main>
    @unless ($mode === 'home' && auth()->guest())
        @livewireScripts
    @endunless
</body>
</html>
