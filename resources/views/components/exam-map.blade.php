@props(['items', 'position' => null, 'graded' => false, 'fromResult' => false])

<nav class="question-map" aria-label="{{ $graded ? __('Mapa da correção') : __('Questões do simulado') }}">
    @foreach ($items as $item)
        @php
            $state = $graded ? $item['outcome'] : $item['state'];
            $label = match ($state) {
                'answered' => __('Respondida'),
                'invalid' => __('Indisponível'),
                default => __('study.'.$state),
            };
            $symbol = match ($state) {
                'correct', 'answered' => '✓',
                'incorrect' => '×',
                'invalid' => '!',
                default => '–',
            };
        @endphp
        <button class="button secondary exam-map-item" type="button" wire:click="{{ $fromResult ? 'seeCorrection' : 'jump' }}({{ $item['position'] }})"
            @if ($item['position'] === $position) aria-current="step" @endif
            data-answer-state="{{ $state }}"
            aria-label="{{ __('Questão :number', ['number' => $item['position']]) }} · {{ $label }}{{ $item['marked'] ? ' · '.__('Marcada') : '' }}">
            <span>{{ $item['position'] }}</span>
            <span aria-hidden="true">{{ $symbol }}{{ $item['marked'] ? ' ★' : '' }}</span>
        </button>
    @endforeach
</nav>
<p class="hint exam-map-legend">
    {{ $graded ? __('✓ Correta · × Incorreta · – Em branco · ! Indisponível · ★ Marcada') : __('✓ Respondida · – Em branco · ! Indisponível · ★ Marcada') }}
</p>
