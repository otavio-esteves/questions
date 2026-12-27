@props(['exam' => false])

<div class="actions answer-controls">
    <label class="check-row">
        <input type="radio" name="{{ $exam ? 'exam-selection' : 'selection' }}" value="" wire:model="selection">
        {{ __('Deixar em branco') }}
    </label>
    <label class="check-row">
        <input type="checkbox" wire:model="marked">
        {{ $exam ? __('Marcar para conferir neste simulado') : __('Marcar para conferir neste treino') }}
    </label>
</div>
