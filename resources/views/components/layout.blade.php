@props(['title' => null])

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | Questions' : 'Questions' }}</title>
    @vite('resources/css/app.css')
</head>
<body>
    <a class="skip-link" href="#conteudo">{{ __('Pular para o conteúdo') }}</a>
    <header class="site-header">
        <div class="page-width header-inner">
            <a class="brand" href="{{ route('home') }}">Questions</a>
            <nav class="account-nav" aria-label="{{ __('Conta') }}">
                @auth
                    @if (app()->environment(['local', 'testing']))
                        @can('viewAny', \App\Models\QuestionRevision::class)
                            <a class="nav-link" href="{{ route('editorial.index') }}">{{ __('Editorial') }}</a>
                        @endcan
                    @endif
                    <a class="nav-link" href="{{ route('account') }}">{{ __('Minha conta') }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav-link" type="submit">{{ __('Sair') }}</button>
                    </form>
                @else
                    <a class="nav-link" href="{{ route('login') }}">{{ __('Entrar') }}</a>
                    <a class="button compact" href="{{ route('register') }}">{{ __('Criar conta') }}</a>
                @endauth
            </nav>
        </div>
    </header>
    <main id="conteudo" class="page-width content" tabindex="-1">
        {{ $slot }}
    </main>
    <footer class="page-width site-footer">Esteves Foundation</footer>
</body>
</html>
