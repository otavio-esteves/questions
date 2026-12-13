<x-layout :title="__('Minha conta')" :back="route('study.selection')" mode="account">
    <section class="screen account-screen reveal" aria-labelledby="account-heading">
        <header class="lead"><h1 id="account-heading">{{ __('Minha conta') }}</h1></header>
        <dl class="account-details">
            <div>
                <dt>{{ __('Nome') }}</dt>
                <dd>{{ auth()->user()->name }}</dd>
            </div>
            <div>
                <dt>{{ __('E-mail') }}</dt>
                <dd>{{ auth()->user()->email }}</dd>
            </div>
        </dl>

        <div class="actions">
            <a class="button ghost" href="{{ route('account.settings') }}">{{ __('Configurações') }}</a>
            <a class="button ghost" href="{{ route('security.index') }}">{{ __('Segurança da conta') }}</a>
            <a class="button ghost" href="{{ route('privacy.index') }}">{{ __('Meus dados') }}</a>
        </div>
    </section>
</x-layout>
