<x-auth-layout :title="__('Confirme sua senha')">
    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf
        <x-field name="password" :label="__('Senha')" type="password" autocomplete="current-password" required />
        <button class="button" type="submit">{{ __('Confirmar') }}</button>
    </form>
</x-auth-layout>
