@php($activityTitle = \App\Study\StudyPaths::title($context))
<x-layout :title="__('Simulados')" :back="\App\Study\StudyPaths::back($context)" mode="selection">
    <section class="screen selection" aria-labelledby="exam-title">
        <header class="lead">
            @if ($activityTitle || isset($filters['exam']))<p class="hint">{{ $activityTitle ?? $filters['exam'] }}</p>@endif
            <h1 id="exam-title">{{ __('Simulados') }}</h1>
        </header>
        @unless (config('questions.public_preview'))
            <x-personal-study-nav />
        @endunless
        <x-editorial-errors />
        @if (isset(\App\Actions\Catalog\ListEligibleQuestions::TYPE_TWO_ORDER[$filters['exam'] ?? '']))
            <nav class="catalog-actions" aria-label="{{ __('Caderno da prova') }}">
                @foreach ([1, 2] as $type)
                    <a class="button secondary" href="{{ route('exam.index', ['paper_type' => $type] + $filters + $context) }}"
                        @if (($filters['paper_type'] ?? 1) === $type) aria-current="page" @endif>
                        {{ __('Caderno tipo :type', ['type' => $type]) }}
                    </a>
                @endforeach
            </nav>
            <p class="hint">{{ __('Os dois cadernos têm as mesmas questões em ordens diferentes. A correção indica a numeração do tipo 1.') }}</p>
        @endif
        @isset($filters['exam_day'])
            <x-enem-days :filters="$filters" :context="$context" />
            <p class="hint">{{ $filters['exam_day'] === 1 ? __('Linguagens e ciências humanas. Escolha uma língua estrangeira para as cinco primeiras questões.') : __('Ciências da natureza e matemática.') }}</p>
        @endisset
        @if ($available > 0)
        <form class="editor-card" method="post" action="{{ route('exam.start') }}">
            @csrf
            @foreach ($filters + $context as $field => $value)
                <input name="{{ $field }}" type="hidden" value="{{ $value }}">
            @endforeach
            <h2>{{ __('Configurar simulado') }}</h2>
            <p class="hint">{{ trans_choice(':count questão disponível|:count questões disponíveis', $available) }} · {{ __('Correção no final') }}</p>
            @if ($defaultDuration !== null)
                <p class="hint">{{ __('Sugestão para a edição') }} · {{ trans_choice(':count questão|:count questões', $defaultCount) }} · {{ __(':minutes min', ['minutes' => $defaultDuration]) }}. {{ __('Você pode ajustar os dois valores.') }}</p>
            @endif
            @if (config('questions.preview_papers'))
                <p class="hint">
                    @if ($guestExpiry)
                        {{ __('Você pode retomar seus simulados neste navegador até :date, no horário de Brasília, inclusive sem cronômetro.', ['date' => $guestExpiry->format('d/m/Y H:i')]) }}
                    @else
                        {{ __('Como visitante, você pode retomar seus simulados neste navegador por até sete dias.') }}
                    @endif
                </p>
            @endif
            <div class="catalog-filter-grid exam-fields">
                <div class="field">
                    <label for="count">{{ __('Quantidade de questões') }}</label>
                    <input name="count" id="count" type="number" min="1" max="{{ $maxCount }}" value="{{ old('count', $defaultCount) }}" required @error('count') aria-invalid="true" @enderror>
                </div>
                @if ($maxMinutes >= 5)
                <div class="field">
                    <label for="duration">{{ __('Tempo em minutos') }}</label>
                    <input name="duration" id="duration" type="number" min="5" max="{{ $maxMinutes }}" value="{{ old('duration', $defaultDuration) }}" aria-describedby="duration-note" @error('duration') aria-invalid="true" @enderror>
                    <p class="hint" id="duration-note">{{ __('De 5 a :max minutos. Deixe em branco para fazer sem cronômetro.', ['max' => $maxMinutes]) }}</p>
                </div>
                @else
                    <p class="hint">{{ __('Restam menos de cinco minutos de sessão. Você pode iniciar sem cronômetro.') }}</p>
                @endif
            </div>
            <div class="catalog-actions"><button type="submit" class="button">{{ __('Iniciar simulado') }}</button></div>
        </form>
        @else
            <div class="editor-card">
                <p>{{ __('Nenhuma questão disponível para montar o simulado com esta seleção.') }}</p>
                <div class="actions"><a class="button secondary" href="{{ route('catalog.index', $filters) }}">{{ __('Voltar ao catálogo') }}</a></div>
            </div>
        @endif
        <h2>{{ __('Seus simulados') }}</h2>
        <ul class="catalog-list">
            @forelse ($sessions as $session)
                <li>
                    <p>
                        @isset($session->filters['exam']){{ $session->filters['exam'] }} · @endisset
                        @isset($session->filters['paper_type']){{ __('Tipo :type', ['type' => $session->filters['paper_type']]) }} · @endisset
                        @isset($session->filters['exam_day']){{ __(':dayº dia', ['day' => $session->filters['exam_day']]) }} · @endisset
                        @isset($session->filters['language']){{ __(\App\Actions\Catalog\ListEligibleQuestions::ENEM_LANGUAGES[$session->filters['language']] ?? '') }} · @endisset
                        {{ trans_choice(':count questão|:count questões', $session->item_count) }} · {{ $session->started_at->setTimezone(auth()->user()?->timezone ?? 'America/Sao_Paulo')->format('d/m/Y H:i') }}
                    </p>
                    <a class="text-link" href="{{ route('exam.show', $session->public_id) }}">{{ $session->status === 'active' && ($session->expires_at === null || $session->expires_at->isFuture()) ? __('Retomar simulado') : __('Ver resultado') }}</a>
                </li>
            @empty
                <li>{{ __('Você ainda não iniciou um simulado.') }}</li>
            @endforelse
        </ul>
        <x-page-nav :page="$sessions" />
    </section>
</x-layout>
