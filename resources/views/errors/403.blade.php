<x-auth-layout :title="__('Acesso indisponível')">
    <p>{{ __('Confira se o link está válido ou entre na conta correspondente.') }}</p>
    <p><a href="{{ route('home') }}">{{ __('Voltar ao início') }}</a></p>
</x-auth-layout>
