<x-auth-layout :title="__('Fazer login')">
    @if (session('status'))
        <p class="status" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <x-field name="email" :label="__('E-mail')" type="email" :value="old('email')" autocomplete="username" maxlength="255" required />
        <x-field name="password" :label="__('Senha')" type="password" autocomplete="current-password" required />
        <button class="button" type="submit">{{ __('Entrar') }}</button>
    </form>

    <div class="auth-links">
        <a class="text-link" href="{{ route('password.request') }}">{{ __('Esqueci minha senha') }}</a>
        <a class="text-link" href="{{ route('register') }}">{{ __('Criar conta') }}</a>
    </div>
</x-auth-layout>
