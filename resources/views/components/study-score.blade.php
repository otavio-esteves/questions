@props(['correct', 'total', 'stats', 'title' => null, 'detail' => null])

<div class="result-overview">
    @if ($title)<h2>{{ $title }}</h2>@endif
    @if ($total > 0)
        <dl class="score">
            <dt>{{ __('Acertos') }}</dt>
            <dd>{{ $correct }}<span> / {{ $total }}</span></dd>
        </dl>
    @else
        <p class="hint">{{ __('Nota indisponível') }}</p>
    @endif
    @if ($detail)<p class="hint">{{ $detail }}</p>@endif
    <dl class="result-stats">
        @foreach ($stats as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>
</div>
