<x-auth-layout :title="__('Confirme seu e-mail')">
    <p>{{ __('Abra o link que enviamos para :email para acessar sua conta.', ['email' => auth()->user()->email]) }}</p>

    @if (session('status') === 'verification-link-sent')
        <p class="status" role="status">{{ __('Enviamos um novo link de confirmação.') }}</p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="button" type="submit">{{ __('Reenviar link') }}</button>
    </form>
</x-auth-layout>
