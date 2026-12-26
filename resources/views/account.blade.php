<x-layout :title="__('Minha conta')" :back="route('study.selection')" mode="account">
    <section class="screen account-screen" aria-labelledby="account-heading">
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

        <nav class="account-links" aria-label="{{ __('Opções da conta') }}">
            @foreach (['account.settings' => __('Configurações'), 'security.index' => __('Segurança da conta'), 'privacy.index' => __('Meus dados')] as $route => $label)
                <a href="{{ route($route) }}">{{ $label }} <span class="choice-arrow" aria-hidden="true">→</span></a>
            @endforeach
        </nav>
        <a class="button" href="{{ route('study.selection') }}">{{ __('Ir para o estudo') }}</a>
    </section>
</x-layout>
