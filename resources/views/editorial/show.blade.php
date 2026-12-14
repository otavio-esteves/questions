<x-layout :title="__('Prévia editorial')">
    @vite('resources/js/study-math.js')
    @php($direct = \App\Models\QuestionRevision::allowsLocalContent())
    <section class="editor" aria-labelledby="preview-heading">
        <header>
            <a class="text-link" href="{{ route('editorial.index') }}">{{ __('Voltar ao editorial') }}</a>
            <h1 id="preview-heading">{{ __('Prévia editorial') }}</h1>
            <p class="hint">{{ __('Revisão :number', ['number' => $revision->revision_no]) }} · {{ __('editorial.status.'.$revision->status) }}</p>
            @if ($revision->validity === 'annulled')
                <p role="status">{{ __('Revisão anulada') }}</p>
            @elseif ($revision->status === 'published' && ! $isCurrent)
                <p class="hint">{{ __('Revisão substituída') }}</p>
            @endif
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
            @if ($revision->import_metadata)
                <p class="hint">{{ $revision->import_metadata->objective }}</p>
            @endif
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
            @if ($imageRights->isNotEmpty())
                <h2>{{ __('Direitos das imagens') }}</h2>
                <ul class="editor-list">
                    @foreach ($imageRights as $image)
                        <li>
                            {{ $image->attribution }} · {{ $image->license_code }}
                            <p class="hint">{{ $image->rights_evidence }}</p>
                            @if (in_array($image->public_id, $availableImages, true))
                                @can('import', \App\Models\QuestionRevision::class)
                                    <details class="extra-options">
                                        <summary>{{ __('Retirar imagem') }}</summary>
                                        <form class="editor-form" method="post" action="{{ route('editorial.media.withdraw', [$revision, $image->public_id]) }}">
                                            @csrf
                                            <x-editorial-field name="reason" :label="__('Motivo da retirada')" :id="'asset-reason-'.$image->public_id" multiline maxlength="3000" required />
                                            <button type="submit" class="button secondary">{{ __('Retirar de todas as questões') }}</button>
                                        </form>
                                    </details>
                                @endcan
                            @else
                                <p class="hint">{{ __('Imagem retirada') }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <h2>{{ __('Referência') }}</h2>
            <p>{{ $revision->reference_title }}</p>
            <p class="hint">{{ $revision->reference_locator }}</p>
            @if ($revision->import_metadata)
                <h2>{{ __('Detalhes da importação') }}</h2>
                @php($source = $revision->import_metadata->source)
                <dl class="account-details">
                    @foreach (['kind' => __('Origem'), 'organization' => __('Banca'), 'exam' => __('Prova'), 'year' => __('Ano'), 'role' => __('Cargo'), 'locator' => __('Localizador'), 'question_number' => __('Número'), 'exam_url' => __('Endereço da prova'), 'answer_key_url' => __('Endereço do gabarito oficial')] as $field => $label)
                        @if (isset($source->{$field}))
                            <div><dt>{{ $label }}</dt><dd>{{ $source->{$field} }}</dd></div>
                        @endif
                    @endforeach
                </dl>
                <ul class="editor-list">
                    @foreach ($revision->import_metadata->references as $reference)
                        <li>
                            <p>{{ $reference->title }}</p>
                            <p class="hint">{{ $reference->locator }}</p>
                            @if (isset($reference->url, $reference->accessed_on))
                                <p class="hint">{{ $reference->url }} · {{ __('Acesso em :date', ['date' => $reference->accessed_on]) }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="hint">{{ $revision->import_metadata->provenance->created_on }} · {{ $revision->import_metadata->provenance->notes }}</p>
            @endif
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
            @if ($isCurrent)
                @can('revise', $revision)
                    <form method="post" action="{{ route('editorial.revise', $revision) }}">
                        @csrf
                        <button type="submit" class="button secondary">{{ __('Criar nova revisão') }}</button>
                    </form>
                @endcan
            @endif
            @can('update', $revision)
                @if (in_array($revision->status, ['draft', 'rejected', 'approved'], true))
                    <a class="button secondary" href="{{ route('editorial.edit', $revision) }}">{{ __('Editar questão') }}</a>
                @endif
                @if ($revision->status === 'draft' && ! $direct)
                    <form method="post" action="{{ route('editorial.submit', $revision) }}">
                        @csrf
                        <input type="hidden" name="draft_version" value="{{ $revision->draft_version }}">
                        <button type="submit" class="button">{{ __('Enviar para revisão') }}</button>
                    </form>
                @endif
            @endcan
            @if (($direct && in_array($revision->status, ['draft', 'in_review', 'approved'], true) && (auth()->user()?->can('update', $revision) || auth()->user()?->can('publish', $revision)))
                || (! $direct && $revision->status === 'approved' && auth()->user()?->can('publish', $revision)))
                <form method="post" action="{{ route('editorial.publish', $revision) }}">
                    @csrf
                    <input type="hidden" name="reviewed_hash" value="{{ $revision->content_hash }}">
                    <button type="submit" class="button">{{ __('Adicionar ao treino') }}</button>
                </form>
            @endif
        </div>

        @can('restrict', $revision)
            <details class="extra-options">
                <summary>{{ __('Anulação e retirada') }}</summary>
                <form class="editor-form" method="post" action="{{ route('editorial.annul', $revision) }}">
                    @csrf
                    <x-editorial-field name="reason" :label="__('Motivo da restrição')" multiline maxlength="3000" required />
                    <div class="editor-actions">
                        @if ($revision->validity !== 'annulled')
                            <button type="submit" class="button secondary">{{ __('Anular esta revisão') }}</button>
                        @endif
                        <button type="submit" class="button secondary" formaction="{{ route('editorial.withdraw', $revision) }}">{{ __('Retirar a questão inteira') }}</button>
                    </div>
                </form>
            </details>
        @endcan

        @can('review', $revision)
            @if ($revision->status === 'in_review' && ! $direct)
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
