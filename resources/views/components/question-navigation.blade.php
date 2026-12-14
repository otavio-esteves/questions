@props(['position', 'total', 'method', 'nextThrough' => null, 'nextAction' => null])

@if ($total > 1)
    <nav class="question-navigation" aria-label="{{ __('Navegação entre questões') }}" {{ $attributes }}>
        <button class="question-arrow" type="button" aria-label="{{ __('Questão anterior') }}"
            wire:click="{{ $method }}({{ $position - 1 }})" @disabled($position <= 1)>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M19 12H5m6 6-6-6 6-6" />
            </svg>
        </button>
        <button class="question-arrow" type="button" aria-label="{{ __('Questão seguinte') }}"
            wire:click="{{ $nextAction ?? $method.'('.($position + 1).')' }}"
            @if ($nextAction !== null) wire:loading.attr="disabled" wire:target="{{ $nextAction }}" @endif
            @disabled($nextAction === null && $position >= ($nextThrough ?? $total))>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M5 12h14m-6-6 6 6-6 6" />
            </svg>
        </button>
    </nav>
@endif
