@props(['sessions', 'manage' => false])

<ul class="catalog-list active-sessions">
    @foreach ($sessions as $session)
        @php
            $exam = $session->mode === 'exam';
            $label = match ($session->mode) {
                'exam' => __('Continuar simulado'),
                'review' => __('Continuar revisão'),
                default => __('Continuar treino'),
            };
            $timezone = auth()->user()?->timezone ?? 'America/Sao_Paulo';
        @endphp
        <li>
            <div class="resume-item">
                <div id="session-{{ $session->public_id }}">
                    <strong>{{ $session->description() ?: __('Questões') }}</strong>
                    <p class="hint">{{ __('Questão :position de :total', ['position' => $session->cursor, 'total' => $session->item_count]) }}
                        @if ($session->expires_at)
                            · {{ __('Até :date', ['date' => $session->expires_at->setTimezone($timezone)->format('d/m H:i')]) }}
                        @else
                            · {{ $session->started_at->setTimezone($timezone)->format('d/m H:i') }}
                        @endif
                    </p>
                </div>
                <a class="button" aria-describedby="session-{{ $session->public_id }}" href="{{ route($exam ? 'exam.show' : 'practice.show', $session->public_id) }}">{{ $label }}</a>
            </div>
            @if ($manage && ! $exam)
                <details class="extra-options">
                    <summary>{{ __('Encerrar sessão') }}</summary>
                    <form method="post" action="{{ route('practice.abandon', $session->public_id) }}" class="disclosure-body">
                        @csrf
                        <p>{{ __('Após encerrar, você não poderá retomar esta sessão. As respostas registradas serão preservadas.') }}</p>
                        <button class="button secondary" type="submit">{{ __('Confirmar encerramento') }}</button>
                    </form>
                </details>
            @endif
        </li>
    @endforeach
</ul>
