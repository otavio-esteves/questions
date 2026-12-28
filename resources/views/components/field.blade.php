@props(['name', 'label', 'type' => 'text', 'value' => null])

<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if (is_string($value)) value="{{ $value }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @if ($type === 'date' && $errors->keys()[0] === $name) autofocus @endif @enderror
        {{ $attributes }}>
    @error($name)
        <p id="{{ $name }}-error" class="field-error" role="alert">{{ $message }}</p>
    @enderror
</div>
