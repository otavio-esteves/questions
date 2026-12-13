@props(['name', 'label', 'value' => null, 'multiline' => false, 'errorKey' => null, 'id' => null])

@php
    $key = $errorKey ?? $name;
    $id ??= str_replace('.', '-', $key);
    $stored = old($key, $value);
@endphp

<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    @if ($multiline)
        <textarea name="{{ $name }}" id="{{ $id }}" rows="3" @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror {{ $attributes }}>{{ is_string($stored) ? $stored : '' }}</textarea>
    @else
        <input name="{{ $name }}" id="{{ $id }}" value="{{ is_string($stored) ? $stored : '' }}"
            @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror {{ $attributes }}>
    @endif
    @error($key)
        <p id="{{ $id }}-error" class="field-error">{{ $message }}</p>
    @enderror
</div>
