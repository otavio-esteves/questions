<x-layout :title="__('Minha conta')">
    <section class="form-panel" aria-labelledby="account-heading">
        <h1 id="account-heading">{{ __('Minha conta') }}</h1>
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

        <livewire:account-timezone />
    </section>
</x-layout>
