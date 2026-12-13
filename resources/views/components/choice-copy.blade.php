@props(['choice', 'arrow' => true])

<span class="choice-copy">
    <strong>{{ $choice['title'] }}</strong>
    @isset($choice['description'])<span class="hint">{{ $choice['description'] }}</span>@endisset
</span>
@if ($arrow)<span class="choice-arrow" aria-hidden="true">→</span>@endif
