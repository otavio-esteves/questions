<x-layout :title="__('Prévia editorial')">
    <section class="editor" aria-labelledby="preview-heading">
        <header>
            <a class="text-link" href="{{ route('editorial.index') }}">{{ __('Voltar ao editorial') }}</a>
            <h1 id="preview-heading">{{ __('Prévia editorial') }}</h1>
            <p class="hint">{{ __('Revisão :number', ['number' => $revision->revision_no]) }} · {{ __('editorial.status.'.$revision->status) }}</p>
        </header>

        @if (session('status'))
            <p class="status" role="status">{{ session('status') }}</p>
        @endif
        <x-editorial-errors />

        @if ($rejection)
            <p class="editor-card">{{ __('Parecer anterior') }}<br>{{ $rejection }}</p>
        @endif

        <div class="editor-card">
            <p class="hint">{{ $revision->taxonomy_snapshot['area']['label'] }} / {{ $revision->taxonomy_snapshot['discipline']['label'] }} / {{ $revision->taxonomy_snapshot['topic']['label'] }}</p>
            <h2>{{ $revision->taxonomy_snapshot['objective']['label'] }}</h2>
            <div class="markdown">{{ $stem }}</div>
            <ol class="editor-list">
                @foreach ($options as $option)
                    <li>
                        <p class="hint">{{ __('Alternativa :letter', ['letter' => chr(65 + $loop->index)]) }} @if ($option['correct']) · {{ __('Correta') }} @endif</p>
                        <div class="markdown">{{ $option['text'] }}</div>
                        <div class="markdown hint">{{ $option['explanation'] }}</div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="editor-card">
            <h2>{{ __('Explicação geral') }}</h2>
            <div class="markdown">{{ $explanation }}</div>
            <h2>{{ __('Referência') }}</h2>
            <p>{{ $revision->reference_title }}</p>
            <p class="hint">{{ $revision->reference_locator }}</p>
            <h2>{{ __('Direitos') }}</h2>
            <p>{{ $revision->license_code === 'pending' ? __('Licença pendente') : $revision->license_code }}</p>
            @if ($revision->attribution)
                <p>{{ $revision->attribution }}</p>
            @endif
            @if ($revision->rights_evidence)
                <p class="hint">{{ __('Evidência privada') }}</p>
                <p>{{ $revision->rights_evidence }}</p>
            @endif
        </div>

        <div class="editor-actions">
            @can('update', $revision)
                @if (in_array($revision->status, ['draft', 'rejected', 'approved'], true))
                    <a class="button secondary" href="{{ route('editorial.edit', $revision) }}">{{ __('Editar questão') }}</a>
                @endif
                @if ($revision->status === 'draft')
                    <form method="post" action="{{ route('editorial.submit', $revision) }}">
                        @csrf
                        <input type="hidden" name="draft_version" value="{{ $revision->draft_version }}">
                        <button type="submit" class="button">{{ __('Enviar para revisão') }}</button>
                    </form>
                @endif
            @endcan
            @can('publish', $revision)
                @if ($revision->status === 'approved')
                    <form method="post" action="{{ route('editorial.publish', $revision) }}">
                        @csrf
                        <input type="hidden" name="reviewed_hash" value="{{ $revision->content_hash }}">
                        <button type="submit" class="button">{{ __('Publicar no laboratório') }}</button>
                    </form>
                @endif
            @endcan
        </div>

        @can('review', $revision)
            @if ($revision->status === 'in_review')
                <form class="editor-card" method="post" action="{{ route('editorial.review', $revision) }}">
                    @csrf
                    <input type="hidden" name="reviewed_hash" value="{{ $revision->content_hash }}">
                    <fieldset>
                        <legend>{{ __('Checklist de aprovação') }}</legend>
                        @foreach ($checklist as $criterion => $label)
                            <label class="check-row">
                                <input type="checkbox" name="checklist[{{ $criterion }}]" value="1" @checked(old('checklist.'.$criterion))>
                                {{ __($label) }}
                            </label>
                        @endforeach
                    </fieldset>
                    <x-editorial-field name="reason" :label="__('Motivo, obrigatório ao devolver')" multiline maxlength="3000" />
                    <div class="editor-actions">
                        <button type="submit" class="button" name="verdict" value="approved">{{ __('Aprovar revisão') }}</button>
                        <button type="submit" class="button secondary" name="verdict" value="rejected">{{ __('Devolver para edição') }}</button>
                    </div>
                </form>
            @endif
        @endcan
    </section>
</x-layout>
