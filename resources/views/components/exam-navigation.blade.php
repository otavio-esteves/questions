@props(['position', 'total'])

@if ($total > 1)
    <nav class="question-navigation" aria-label="{{ __('Navegação entre questões') }}">
        <button class="question-arrow" type="button" aria-label="{{ __('Questão anterior') }}"
            wire:click="jump({{ $position - 1 }})" @disabled($position <= 1)><span aria-hidden="true">‹</span></button>
        <button class="question-arrow" type="button" aria-label="{{ __('Próxima questão') }}"
            wire:click="jump({{ $position + 1 }})" @disabled($position >= $total)><span aria-hidden="true">›</span></button>
    </nav>
@endif
