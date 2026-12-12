<x-auth-layout :title="__('Recuperar senha')">
    <p>{{ __('Informe o e-mail da sua conta para receber um link de redefinição.') }}</p>

    @if (session('status'))
        <p class="status" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-field name="email" :label="__('E-mail')" type="email" :value="old('email')" autocomplete="username" maxlength="255" required />
        <button class="button" type="submit">{{ __('Enviar link') }}</button>
    </form>
</x-auth-layout>
