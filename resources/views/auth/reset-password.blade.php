<x-auth-layout :title="__('Redefinir senha')">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" :label="__('E-mail')" type="email" :value="old('email', $request->query('email'))" autocomplete="username" maxlength="255" required />
        <x-field name="password" :label="__('Nova senha')" type="password" autocomplete="new-password" minlength="12" maxlength="128" required />
        <x-field name="password_confirmation" :label="__('Confirmar senha')" type="password" autocomplete="new-password" minlength="12" maxlength="128" required />
        <p class="hint">{{ __('Use de 12 a 128 caracteres na senha.') }}</p>
        <button class="button" type="submit">{{ __('Salvar senha') }}</button>
    </form>
</x-auth-layout>
