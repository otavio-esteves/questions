<x-auth-layout :title="__('Muitas tentativas')">
    <p>{{ __('Aguarde um pouco antes de tentar novamente.') }}</p>
    <p><a href="{{ route('home') }}">{{ __('Voltar ao início') }}</a></p>
</x-auth-layout>
