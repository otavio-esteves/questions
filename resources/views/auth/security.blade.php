<x-layout :title="__('Segurança da conta')">
    <section class="editor" aria-labelledby="security-title">
        <header>
            <a class="text-link" href="{{ route('account') }}">{{ __('Voltar à conta') }}</a>
            <h1 id="security-title">{{ __('Verificação em duas etapas') }}</h1>
        </header>
        @if (session('editorial_access_notice'))
            <p class="status" role="status">{{ session('editorial_access_notice') }}</p>
        @endif
        <x-editorial-errors />
        @php($user = auth()->user())
        @if (! $user->two_factor_secret)
            <p>{{ __('Proteja a conta com um código de um aplicativo autenticador.') }}</p>
            <form method="post" action="{{ route('two-factor.enable') }}">
                @csrf
                <button class="button" type="submit">{{ __('Ativar verificação em duas etapas') }}</button>
            </form>
        @else
            @if (! $user->two_factor_confirmed_at)
                <p>{{ __('Escaneie o código com seu aplicativo autenticador e confirme um código de acesso.') }}</p>
                <div class="auth-qr" role="img" aria-label="{{ __('Código QR do autenticador') }}">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <form class="editor-form" method="post" action="{{ route('two-factor.confirm') }}">
                    @csrf
                    <x-editorial-field name="code" :label="__('Código do autenticador')" maxlength="6" required />
                    <button class="button" type="submit">{{ __('Confirmar ativação') }}</button>
                </form>
            @else
                <p role="status">{{ __('Verificação em duas etapas ativa.') }}</p>
                <details class="extra-options">
                    <summary>{{ __('Códigos de recuperação') }}</summary>
                    <ul class="catalog-list">
                        @foreach ($user->recoveryCodes() as $code)
                            <li><code>{{ $code }}</code></li>
                        @endforeach
                    </ul>
                    <form method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                        @csrf
                        <button class="button secondary" type="submit">{{ __('Gerar novos códigos') }}</button>
                    </form>
                </details>
            @endif
            <form method="post" action="{{ route('two-factor.disable') }}">
                @csrf
                @method('DELETE')
                <button class="button secondary" type="submit">{{ __('Desativar verificação em duas etapas') }}</button>
            </form>
        @endif
    </section>
</x-layout>
