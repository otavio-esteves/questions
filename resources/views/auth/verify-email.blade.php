@if (\App\Http\Middleware\RestrictPublicPreview::mailAvailable())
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
@else
    <x-auth-layout :title="__('Conta de teste')">
        <p>{{ __('Você entrou como :name.', ['name' => auth()->user()->name]) }}</p>
        <p>{{ __('A prévia não envia e-mails. Você pode estudar como visitante. O histórico e os favoritos exigem e-mail confirmado.') }}</p>
        <a class="button" href="{{ route('study.selection') }}">{{ __('Estudar como visitante') }}</a>
        <div class="auth-links">
            <a class="text-link" href="{{ route('privacy.index') }}">{{ __('Excluir conta de teste') }}</a>
        </div>
    </x-auth-layout>
@endif
