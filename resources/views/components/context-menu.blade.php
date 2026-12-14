@props(['label' => __('Mais opções'), 'compact' => false])

<details {{ $attributes->class('popover context-menu') }} x-data="popover" x-on:click.outside="close()" x-on:keydown.escape="escape($event)" x-on:focusout="leave($event)">
    <summary class="button ghost context-trigger" aria-label="{{ $label }}">
        @if ($compact)
            <span class="context-dots" aria-hidden="true">⋯</span>
        @else
            {{ $label }}
            <span class="profile-chevron" aria-hidden="true"></span>
        @endif
    </summary>
    <div class="popover-options">{{ $slot }}</div>
</details>
