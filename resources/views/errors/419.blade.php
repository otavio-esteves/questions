<x-auth-layout :title="__('Sessão expirada')">
    <p>{{ __('Abra a página novamente antes de reenviar o formulário.') }}</p>
    <p><a href="{{ route('home') }}">{{ __('Voltar ao início') }}</a></p>
</x-auth-layout>
