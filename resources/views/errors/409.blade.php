<x-auth-layout :title="__('A página mudou')">
    <p>{{ __('Consulte a versão atual antes de repetir a ação.') }}</p>
    <p><a href="{{ route('editorial.index') }}">{{ __('Voltar ao editorial') }}</a></p>
</x-auth-layout>
