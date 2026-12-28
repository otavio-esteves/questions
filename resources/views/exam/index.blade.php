<x-layout :title="__('Simulados')" :back="$back" mode="selection">
    <section class="screen selection" aria-labelledby="exam-title" x-data="examDuration" x-on:click="keepDraft($event)">
        <header class="lead">
            @if ($scopeTitle !== __('Simulado misto'))<p class="hint">{{ $scopeTitle }}</p>@endif
            <h1 id="exam-title">{{ $scopeTitle === __('Simulado misto') ? $scopeTitle : __('Simulados') }}</h1>
            @if (isset($filters['q']))<p class="hint">{{ __('Busca') }} · {{ $filters['q'] }}</p>@endif
        </header>
        @if (!config('questions.public_preview') && !$context && !isset($filters['exam']))
            <x-personal-study-nav />
        @endif
        <x-editorial-errors />
        @if (count($active))
            <x-active-sessions :sessions="$active" />
            @if ($available > 0)
                <a class="button secondary" href="#new-exam">{{ __('Novo simulado') }}</a>
            @endif
        @endif
        @if (isset(\App\Actions\Catalog\ListEligibleQuestions::TYPE_TWO_ORDER[$filters['exam'] ?? '']))
            <x-paper-types :filters="$filters" :context="$context" />
        @endif
        @isset($filters['exam_day'])
            <x-enem-days :days="$days" :filters="$filters" :context="$context" />
            <p class="hint">{{ $filters['exam_day'] === 1 ? __('Linguagens e ciências humanas. Escolha uma língua estrangeira para as cinco primeiras questões.') : __('Ciências da natureza e matemática.') }}</p>
        @endisset
        @if ($available > 0)
            <form id="new-exam" tabindex="-1" class="editor-card" method="post" action="{{ route('exam.start') }}">
                <x-study-start />
                @foreach ($filters + $context as $field => $value)
                    <input name="{{ $field }}" type="hidden" value="{{ $value }}">
                @endforeach
                <p class="hint">{{ trans_choice(':count questão disponível|:count questões disponíveis', $available) }} · {{ __('Correção no final') }} · {{ __('study.feedback.'.$feedbackKind) }}</p>
                @if ($adjusted)<p role="status">{{ implode(' ', $adjusted) }}</p>@endif
                <div class="catalog-filter-grid exam-fields">
                    @if ($maxMinutes >= 5)
                        <label class="check-row">
                            <input type="checkbox" x-model="untimed" x-ref="untimed" @checked(old('duration', $defaultDuration) === null)>
                            {{ __('Sem cronômetro') }}
                        </label>
                    @endif
                    <div class="field">
                        <label for="count">{{ __('Quantidade de questões') }}</label>
                        <input name="count" id="count" x-ref="count" type="number" min="1" max="{{ $maxCount }}" value="{{ old('count', $defaultCount) }}" required @error('count') aria-invalid="true" @enderror>
                    </div>
                    @if ($maxMinutes >= 5)
                        <div class="field">
                            <label for="duration">{{ __('Tempo em minutos') }}</label>
                            <input name="duration" id="duration" x-ref="duration" type="number" min="5" max="{{ $maxMinutes }}" value="{{ old('duration', $defaultDuration) }}" x-bind:disabled="untimed" x-bind:required="!untimed" aria-describedby="duration-note" @error('duration') aria-invalid="true" @enderror>
                        </div>
                        <p class="hint" id="duration-note">{{ __('De 5 a :max minutos.', ['max' => $maxMinutes]) }}</p>
                    @else
                        <p class="hint">{{ __('Restam menos de cinco minutos de sessão. Você pode iniciar sem cronômetro.') }}</p>
                    @endif
                </div>
                <div class="catalog-actions"><button type="submit" class="button">{{ __('Iniciar simulado') }}</button></div>
                @if (config('questions.preview_papers') && !auth()->user()?->canStudy())
                    <p class="hint">
                        @if ($guestExpiry)
                            {{ __('Retome neste navegador até :date (horário de Brasília).', ['date' => $guestExpiry->format('d/m/Y H:i')]) }}
                        @else
                            {{ __('Retome neste navegador por até sete dias.') }}
                        @endif
                    </p>
                @endif
            </form>
        @else
            <div class="editor-card">
                <p>{{ __('Nenhuma questão disponível para montar o simulado com esta seleção.') }}</p>
                <div class="actions"><a class="button secondary" href="{{ route('catalog.index', $filters) }}">{{ __('Voltar ao catálogo') }}</a></div>
            </div>
        @endif
        @if ($sessions && $sessions->total())
            <h2>{{ __('Simulados encerrados') }}</h2>
            <ul class="catalog-list">
                @foreach ($sessions as $session)
                    <li>
                        <p>{{ $session->description() ?: __('Simulado') }}</p>
                        <p class="hint">
                            {{ trans_choice(':count questão|:count questões', $session->item_count) }} · {{ $session->started_at->setTimezone(auth()->user()?->timezone ?? 'America/Sao_Paulo')->format('d/m/Y H:i') }}
                        </p>
                        <a class="text-link" href="{{ route('exam.show', $session->public_id) }}">{{ __('Ver resultado') }}</a>
                    </li>
                @endforeach
            </ul>
            <x-page-nav :page="$sessions" />
        @endif
    </section>
</x-layout>
