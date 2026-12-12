@if ($errors->any())
    <div class="field-error" role="alert">
        <p>{{ __('Confira os campos indicados.') }}</p>
        <ul>
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
