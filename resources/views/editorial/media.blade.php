<x-layout :title="__('Imagens editoriais')">
    <section class="editor" aria-labelledby="images-title">
        <header>
            <a class="text-link" href="{{ route('editorial.index') }}">{{ __('Voltar ao editorial') }}</a>
            <h1 id="images-title">{{ __('Imagens editoriais') }}</h1>
        </header>
        <x-editorial-errors />
        @if (session('asset'))
            <p role="status">{{ __('Imagem cadastrada') }} <code>![{{ __('Descrição da imagem') }}](asset:{{ session('asset') }})</code></p>
        @endif
        <form class="editor-form" method="post" enctype="multipart/form-data" action="{{ route('editorial.media.store') }}">
            @csrf
            <div class="field">
                <label for="image">{{ __('Arquivo PNG, JPEG ou WebP') }}</label>
                <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp" required>
                <p class="hint">{{ __('Até 5 MiB e 8 milhões de pixels.') }}</p>
            </div>
            <div class="field">
                <label for="license_code">{{ __('Licença da imagem') }}</label>
                <select id="license_code" name="license_code" required>
                    @foreach ($licenses as $license)
                        <option value="{{ $license }}" @selected(old('license_code') === $license)>{{ $license }}</option>
                    @endforeach
                </select>
            </div>
            <x-editorial-field name="rights_evidence" :label="__('Evidência dos direitos')" multiline maxlength="3000" required />
            <x-editorial-field name="attribution" :label="__('Atribuição')" maxlength="1000" required />
            <div class="catalog-actions"><button type="submit" class="button">{{ __('Cadastrar imagem') }}</button></div>
        </form>
        <ul class="catalog-list">
            @foreach ($assets as $asset)
                <li><span>{{ $asset->attribution }}</span><code>![{{ __('Descrição da imagem') }}](asset:{{ $asset->public_id }})</code></li>
            @endforeach
        </ul>
        <x-page-nav :page="$assets" />
    </section>
</x-layout>
