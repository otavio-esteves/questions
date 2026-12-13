<p class="hint" role="status" x-show="sending" x-cloak>{{ __('Enviando…') }}</p>
<div x-show="retryable" x-cloak>
    <p class="field-error" role="alert">{{ __('Não foi possível confirmar o recebimento. Sua escolha foi mantida.') }}</p>
    <button class="button" type="button" x-ref="retry" x-on:click="retry">{{ __('Reenviar a mesma resposta') }}</button>
</div>
<div x-show="reloadRequired" x-cloak>
    <p class="field-error" role="alert">{{ __('A sessão mudou ou expirou. Atualize a página para consultar o que foi salvo.') }}</p>
    <button class="button" type="button" x-on:click="reload">{{ __('Atualizar estado da sessão') }}</button>
</div>
