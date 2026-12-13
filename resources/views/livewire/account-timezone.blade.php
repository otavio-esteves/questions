<form id="preferencias" wire:submit="save">
    <div class="field">
        <label for="timezone">{{ __('Fuso horário') }}</label>
        <select id="timezone" wire:model="timezone"
                @error('timezone') aria-invalid="true" aria-describedby="timezone-error" @enderror>
            @foreach ($timezones as $identifier)
                <option value="{{ $identifier }}">{{ str_replace('_', ' ', $identifier) }}</option>
            @endforeach
        </select>
        @error('timezone')
            <p id="timezone-error" class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <button class="button" type="submit" wire:loading.attr="disabled" wire:target="save">
        <span wire:loading.remove wire:target="save">{{ __('Salvar fuso horário') }}</span>
        <span wire:loading wire:target="save">{{ __('Salvando…') }}</span>
    </button>

    <div role="status" aria-atomic="true">
        @if ($saved)
            <p class="status" wire:loading.remove wire:target="save">{{ __('Fuso horário salvo.') }}</p>
        @endif
    </div>
</form>
