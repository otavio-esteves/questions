<?php

namespace App\Actions\Practice;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Review\ReviewAgenda;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\StudySession;
use App\Study\InsufficientPracticeQuestions;
use App\Study\StudyActor;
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

    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(StudyActor $actor, array $input, string $mode = 'practice'): StudySession
    {
        abort_unless(in_array($mode, ['practice', 'exam', 'review'], true) && ($mode === 'practice' || $actor->userId !== null), 403);
        $data = Validator::make($input, [
            'count' => ['sometimes', 'required', 'integer', 'between:1,'.($mode === 'exam' ? self::EXAM_MAX_ITEMS : 50)],
            'duration' => ['nullable', 'integer', 'between:5,'.($mode === 'exam' ? self::EXAM_MAX_MINUTES : 180)],
            'question' => $mode === 'practice' ? ['sometimes', 'required', 'uuid'] : ['prohibited'],
        ])->validate();
        $count = isset($data['question']) ? 1 : (int) ($data['count'] ?? 10);
        [$query, $filters] = $this->catalog->filtered($input);
        if (isset($data['question'])) {
            $query->whereHas('question', fn ($questions) => $questions->where('public_id', $data['question']));
        }

        return DB::transaction(function () use ($actor, $data, $query, $filters, $mode, $count): StudySession {
            $actor->lock();
            $limit = $mode === 'exam' ? 5 : 3;
            $active = StudySession::query()->where('mode', $mode)->where('status', 'active')
                ->where('user_id', $actor->userId)->where('guest_actor_id', $actor->guestId)
                ->where(fn ($scope) => $scope->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->limit($limit)->pluck('id');

            if ($active->count() >= $limit) {
                throw ValidationException::withMessages($mode === 'exam'
                    ? ['exam' => __('Você tem cinco simulados em andamento. Finalize um para continuar.')]
                    : ['sessions' => __('Você atingiu o limite de sessões em andamento desta modalidade. Retome ou encerre uma delas para iniciar outra.')]);
            }

            $candidatesQuery = (clone $query)->select('question_revisions.id', 'question_revisions.question_id');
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
                $candidatesQuery->orderByRaw("CASE WHEN import_metadata->'source'->>'number' ~ '^[0-9]{1,3}$'
                    THEN (import_metadata->'source'->>'number')::integer END ASC NULLS LAST");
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
            $session = new StudySession;
            $session->forceFill([
                'public_id' => (string) Str::uuid(), 'user_id' => $actor->userId, 'guest_actor_id' => $actor->guestId,
                'mode' => $mode, 'status' => 'active', 'cursor' => 1, 'item_count' => $selected->count(),
                'repeated_item_count' => $prioritizeUnseen ? $selected->whereNotNull('last_seen')->count() : 0,
                'filters' => $filters, 'started_at' => $time, 'expires_at' => $expiresAt,
            ])->save();
            $items = [];
            foreach ($selected as $index => $revision) {
                $items[] = [
                    'session_id' => $session->id, 'question_id' => $revision->question_id,
                    'revision_id' => $revision->id, 'position' => $index + 1,
                ];
            }
            DB::table('session_items')->insert($items);

            return $session;
        }, 3);
    }
}
