<x-layout :title="__('Configurações')" :back="route('account')" mode="account">
    <section class="screen account-screen reveal" aria-labelledby="settings-heading">
        <header class="lead"><h1 id="settings-heading">{{ __('Configurações') }}</h1></header>
        <livewire:account-timezone />
    </section>
</x-layout>
