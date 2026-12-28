<x-auth-layout :title="__('Criar conta')">
    @unless (\App\Http\Middleware\RestrictPublicPreview::mailAvailable())
        <p class="hint">{{ __('Esta prévia usa contas de teste e não envia e-mails. Use dados fictícios. O histórico exige confirmação do e-mail.') }}</p>
    @endunless
    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <x-field name="name" :label="__('Nome')" :value="old('name')" autocomplete="name" maxlength="255" required />
        <x-field name="email" :label="__('E-mail')" type="email" :value="old('email')" autocomplete="username" maxlength="255" required />
        <x-field name="password" :label="__('Senha')" type="password" autocomplete="new-password" minlength="12" maxlength="128" required />
        <x-field name="password_confirmation" :label="__('Confirmar senha')" type="password" autocomplete="new-password" minlength="12" maxlength="128" required />
        <p class="hint">{{ __('Use de 12 a 128 caracteres na senha.') }}</p>
        <button class="button" type="submit">{{ __('Criar conta') }}</button>
    </form>
    <div class="auth-links"><a class="text-link" href="{{ route('login') }}">{{ __('Já tenho conta') }}</a></div>
</x-auth-layout>
