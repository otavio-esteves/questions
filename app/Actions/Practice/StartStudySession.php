<?php

namespace App\Actions\Practice;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Review\ReviewAgenda;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\StudySession;
use App\Study\InsufficientPracticeQuestions;
use App\Study\StudyActor;
use App\Study\StudyPaths;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class StartStudySession
{
    public const EXAM_MAX_ITEMS = 90;

    public const EXAM_MAX_MINUTES = 330;

    public function __construct(private readonly ListEligibleQuestions $catalog, private readonly ReviewAgenda $agenda) {}

    /** @return array{int, int} */
    public static function limits(string|int|null $edition): array
    {
        return match ($edition) {
            null => [50, 180],
            ListEligibleQuestions::INSS_2022 => [112, self::EXAM_MAX_MINUTES],
            default => [self::EXAM_MAX_ITEMS, self::EXAM_MAX_MINUTES],
        };
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function examFilters(array $input): array
    {
        if (ListEligibleQuestions::isEnem($input['exam'] ?? null)) {
            $input['exam_day'] ??= in_array($input['area'] ?? null, ['matematica', 'ciencias-da-natureza'], true) ? 2 : 1;
            if (in_array($input['exam_day'], [1, '1'], true) && ($input['topic'] ?? null) === 'espanhol') {
                $input['language'] ??= 'espanhol';
            }
        }

        return $input;
    }

    public static function guestMinutes(CarbonImmutable $time, CarbonImmutable $expiry): int
    {
        // O prazo precisa terminar estritamente antes da expiração da identidade.
        return max(0, (int) ceil($time->diffInSeconds($expiry) / 60) - 1);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(StudyActor $actor, array $input, string $mode = 'practice'): StudySession
    {
        $guestExam = $mode === 'exam' && config('questions.preview_papers');
        abort_unless(in_array($mode, ['practice', 'exam', 'review'], true) && ($mode === 'practice' || $actor->userId !== null || $guestExam), 403);
        $byEdition = $mode === 'exam' || ($mode === 'practice' && ! isset($input['question']));
        [$query, $filters] = $this->catalog->filtered($byEdition ? self::examFilters($input) : $input);
        [$maxCount, $maxMinutes] = self::limits($mode === 'exam' ? ($filters['exam'] ?? null) : null);
        $data = Validator::make($input, [
            'request_id' => ['sometimes', 'required', 'uuid'],
            'count' => ['sometimes', 'required', 'integer', 'between:1,'.$maxCount],
            'duration' => ['nullable', 'integer', 'between:5,'.$maxMinutes],
            'catalog_page' => ['sometimes', 'required', 'integer', 'between:1,2147483647'],
            'question' => $mode === 'practice' ? ['sometimes', 'required', 'uuid'] : ['prohibited'],
        ])->validate();
        $count = isset($data['question']) ? 1 : (int) ($data['count'] ?? 10);
        if (isset($data['question'])) {
            $query->whereHas('question', fn ($questions) => $questions->where('public_id', $data['question']));
        }

        $context = StudyPaths::navigation($input);
        $intent = isset($data['request_id']) ? [
            'owner_key' => $actor->key(), 'operation' => $mode.'.start', 'request_id' => $data['request_id'],
        ] : null;
        ksort($filters);
        $hash = hash('sha256', json_encode([
            $filters, $context, $count, $data['question'] ?? null, (int) ($data['duration'] ?? 0), (int) ($data['catalog_page'] ?? 0),
        ], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $data, $query, $filters, $mode, $count, $context, $intent, $hash): StudySession {
            $guestExpiry = $actor->lock();
            if ($intent !== null) {
                $previous = DB::table('study_intentions')->where($intent)->first();
                if ($previous !== null) {
                    abort_unless(hash_equals($previous->payload_hash, $hash), 409);

                    return $actor->sessions()->where('mode', $mode)->whereKey($previous->session_id)->firstOrFail();
                }
            }
            $limit = $mode === 'exam' && $actor->userId !== null ? 5 : 3;
            $active = $actor->sessions()->where('status', 'active')
                ->when($actor->userId !== null, fn ($sessions) => $sessions->where('mode', $mode))
                ->where(fn ($scope) => $scope->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->limit($limit)->pluck('id');

            if ($active->count() >= $limit) {
                if ($actor->guestId !== null) {
                    throw ValidationException::withMessages(['sessions' => __('Você tem três sessões em andamento. Encerre um treino ou finalize um simulado para continuar.')]);
                }
                throw ValidationException::withMessages($mode === 'exam'
                    ? ['exam' => __('Você tem cinco simulados em andamento. Finalize um para continuar.')]
                    : ['sessions' => __('Você atingiu o limite de sessões em andamento desta modalidade. Retome ou encerre uma delas para iniciar outra.')]);
            }

            $candidatesQuery = (clone $query)->select('question_revisions.id', 'question_revisions.question_id');
            $catalog = $filters;
            $filters = $this->catalog->pinEdition($candidatesQuery, $filters);
            $reviewing = $mode === 'review' && $actor->userId !== null;
            $reviewQuestions = $reviewing ? $this->agenda->dueQuestions($actor->userId) : [];
            if ($reviewing) {
                $candidatesQuery->whereIn('question_revisions.question_id', $reviewQuestions);
            }
            $prioritizeUnseen = $mode === 'practice' && ! isset($data['question']);
            if ($prioritizeUnseen) {
                $seen = DB::table('study_sessions')
                    ->where('user_id', $actor->userId)->where('guest_actor_id', $actor->guestId)
                    ->whereIn('mode', ['practice', 'review'])
                    ->join('session_items', 'session_items.session_id', '=', 'study_sessions.id')
                    ->whereColumn('session_items.position', '<=', 'study_sessions.cursor')
                    ->where('session_items.state', '<>', 'unavailable')
                    ->groupBy('session_items.question_id')
                    ->selectRaw('session_items.question_id, max(session_items.id) as last_seen');

                $candidatesQuery->leftJoinSub($seen, 'seen', 'seen.question_id', '=', 'question_revisions.question_id')
                    ->addSelect('seen.last_seen')->orderByRaw('seen.last_seen ASC NULLS FIRST');
            }

            if ($mode === 'exam' && ($filters['exam'] ?? null) === ListEligibleQuestions::CNH_BANK) {
                $candidatesQuery->orderByRaw("row_number() OVER (
                    PARTITION BY taxonomy_snapshot->'topic'->>'key' ORDER BY random()
                ), random()");
            } elseif ($mode === 'exam' && isset($filters['exam'])) {
                $this->catalog->orderByPaper($candidatesQuery, $filters);
            }
            $candidates = $candidatesQuery->orderByDesc('question_revisions.id')->limit($count)->get();
            Question::query()->whereKey($candidates->pluck('question_id')->all())->orderBy('id')->lock('FOR SHARE')->get(['id']);
            $eligible = QuestionRevision::query()->eligible()->whereKey($candidates->modelKeys())
                ->orderBy('id')->lock('FOR SHARE')->pluck('id')->all();
            $selected = $candidates->whereInStrict('id', $eligible)->values();
            if ($reviewing) {
                $positions = array_flip($reviewQuestions);
                $stillDue = $this->agenda->dueQuestions($actor->userId);
                $selected = $selected->whereInStrict('question_id', $stillDue)
                    ->sortBy(fn (QuestionRevision $item): int => $positions[$item->question_id])->values();
            }

            if ($mode === 'exam' && $selected->count() < $count) {
                throw ValidationException::withMessages(['count' => __('Há :available questões disponíveis para esses filtros.', ['available' => $selected->count()])]);
            }

            if ($selected->isEmpty()) {
                throw ValidationException::withMessages(['practice' => __('Nenhuma questão disponível para iniciar o treino.')]);
            }

            if ($mode === 'practice' && $selected->count() < $count) {
                throw new InsufficientPracticeQuestions($count, $selected->count(), $filters);
            }

            $time = CarbonImmutable::parse((string) DB::scalar('select clock_timestamp()'));
            $expiresAt = $mode !== 'exam' ? $time->addHours(24)
                : (isset($data['duration']) ? $time->addMinutes((int) $data['duration']) : null);
            if ($guestExpiry !== null) {
                abort_if($time->gte($guestExpiry), 404);
                if ($mode === 'exam' && $expiresAt?->gte($guestExpiry)) {
                    $minutes = self::guestMinutes($time, $guestExpiry);
                    throw ValidationException::withMessages(['duration' => $minutes < 5
                        ? __('Sua sessão de visitante termina em breve. Deixe o tempo em branco ou volte após o vencimento.')
                        : __('Sua sessão de visitante termina antes do prazo escolhido. Use até :minutes minutos ou deixe o tempo em branco.', ['minutes' => $minutes])]);
                }
                if ($mode === 'practice' && $expiresAt->gt($guestExpiry)) {
                    $expiresAt = $guestExpiry;
                }
            }
            if (isset($data['catalog_page'])) {
                $filters['catalog'] = $catalog + $context + ['page' => (int) $data['catalog_page']];
                if (isset($data['question'])) {
                    $filters['catalog_question'] = $data['question'];
                }
            }
            $session = new StudySession;
            $session->forceFill([
                'public_id' => (string) Str::uuid(), 'user_id' => $actor->userId, 'guest_actor_id' => $actor->guestId,
                'mode' => $mode, 'status' => 'active', 'cursor' => 1, 'item_count' => $selected->count(),
                'repeated_item_count' => $prioritizeUnseen ? $selected->whereNotNull('last_seen')->count() : 0,
                'filters' => $filters + $context, 'started_at' => $time, 'expires_at' => $expiresAt,
            ])->save();
            $items = [];
            foreach ($selected as $index => $revision) {
                $items[] = [
                    'session_id' => $session->id, 'question_id' => $revision->question_id,
                    'revision_id' => $revision->id, 'position' => $index + 1,
                ];
            }
            DB::table('session_items')->insert($items);
            if ($intent !== null) {
                DB::table('study_intentions')->insert($intent + [
                    'session_id' => $session->id, 'payload_hash' => $hash, 'result_kind' => 'started', 'created_at' => $time,
                ]);
            }

            return $session;
        }, 3);
    }
}
