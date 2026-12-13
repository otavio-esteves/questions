@props(['correct', 'total', 'stats', 'title' => null, 'detail' => null])

<div class="result-overview">
    @if ($title)<h2>{{ $title }}</h2>@endif
    <dl class="score">
        <dt>{{ __('Acertos') }}</dt>
        <dd>{{ $correct }}<span> / {{ $total }}</span></dd>
    </dl>
    @if ($detail)<p class="hint">{{ $detail }}</p>@endif
    <dl class="result-stats">
        @foreach ($stats as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>
</div>
