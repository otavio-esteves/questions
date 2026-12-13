<x-auth-layout :title="__('Verificação em duas etapas')">
    <form method="post" action="{{ route('two-factor.login.store') }}">
        @csrf
        <x-field name="code" :label="__('Código do autenticador')" autocomplete="one-time-code" inputmode="numeric" maxlength="6" required />
        <button class="button" type="submit">{{ __('Confirmar acesso') }}</button>
    </form>
    <details class="extra-options">
        <summary>{{ __('Usar código de recuperação') }}</summary>
        <form method="post" action="{{ route('two-factor.login.store') }}">
            @csrf
            <x-field name="recovery_code" :label="__('Código de recuperação')" autocomplete="off" required />
            <button class="button secondary" type="submit">{{ __('Confirmar código de recuperação') }}</button>
        </form>
    </details>
</x-auth-layout>
