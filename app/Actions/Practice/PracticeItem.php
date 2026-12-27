<?php

namespace App\Actions\Practice;

use App\Actions\Review\ReviewAgenda;
use App\Models\Attempt;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\SessionItem;
use App\Models\StudySession;
use App\Study\StudyActor;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * @phpstan-type OptionView array{id: string, text: string, correct?: bool, explanation?: string}
 * @phpstan-type PracticeView array{phase: string, position: int, total: int, cursor: int, repeated: int, completed: bool, type?: string, stem?: string, topic?: string, options?: list<OptionView>, revision?: int, kind?: string, outcome?: string, explanation?: string, reference_title?: string, paper_locator?: string, reference_locator?: string, selected?: ?string, question_id?: string, attribution?: string, prompt_media?: list<string>, prompt_images?: array<string, array{width:int, height:int, attribution:string}>, prompt_credits?: list<string>, feedback_media?: list<string>, feedback_images?: array<string, array{width:int, height:int, attribution:string}>, feedback_credits?: list<string>, feedback_kind?: string, score?: array{correct: int, answered: int, blank: int, unavailable: int}, review_positions?: list<int>, marked_positions?: list<int>}
 */
final class PracticeItem
{
    public function __construct(private readonly ReviewAgenda $agenda) {}

    public function abandon(StudyActor $actor, string $publicId): void
    {
        DB::transaction(function () use ($actor, $publicId): void {
            $actor->lock();
            $session = $this->session($publicId, $actor);
            if ($session->status === 'active') {
                $time = CarbonImmutable::parse((string) DB::scalar('select clock_timestamp()'));
                $status = $session->expires_at !== null && $time->gte($session->expires_at) ? 'expired' : 'abandoned';
                $session->forceFill(['status' => $status, 'finalized_at' => $time])->save();
            }
        }, 3);
    }

    /** @return PracticeView */
    public function view(StudyActor $actor, string $publicId, ?int $position = null, bool $explain = false): array
    {
        return DB::transaction(function () use ($actor, $publicId, $position, $explain): array {
            $actor->lock();
            $session = $this->session($publicId, $actor);
            $completed = $session->status === 'finalized';
            $reviewing = $completed && $position !== null;
            $position ??= $session->cursor;
            abort_unless($position >= 1 && $position <= $session->cursor, 404);
            $base = [
                'position' => $position, 'total' => $session->item_count, 'cursor' => $session->cursor,
                'repeated' => $session->repeated_item_count, 'completed' => $completed,
            ];
            if ($session->status !== 'active' && ! $reviewing) {
                return ['phase' => $session->status] + $base + ($completed ? $this->results($session) : []);
            }

            [$session, $item, $question, $revision, $now] = $this->lockedContext($session, $position);
            if ($this->expireIfDue($session, $now)) {
                return ['phase' => 'expired'] + $base;
            }

            if (! $this->available($question, $revision) || $item->state === 'unavailable') {
                return ['phase' => 'unavailable'] + $base;
            }

            $prompt = $base + PracticeQuestionView::prompt($revision, (int) ($session->filters['paper_type'] ?? 1));

            if (! in_array($item->state, ['answered', 'skipped'], true)) {
                return ['phase' => 'pending', 'options' => PracticeQuestionView::options($revision)] + $prompt;
            }

            $attempt = $item->state === 'answered' ? $item->attempt()->firstOrFail() : null;
            $answer = ['phase' => $item->state, 'question_id' => $question->public_id] + $prompt;
            if ($attempt !== null) {
                $answer += ['kind' => $attempt->kind, 'outcome' => $attempt->outcome];
            }
            if (! $explain || ($attempt === null && ! $completed)) {
                return $answer;
            }

            return $answer + PracticeQuestionView::feedback($revision, $attempt?->option_id);
        }, 3);
    }

    /** @return array{score: array{correct: int, answered: int, blank: int, unavailable: int}, review_positions: list<int>, marked_positions: list<int>} */
    private function results(StudySession $session): array
    {
        $items = DB::table('session_items')->where('session_items.session_id', $session->id)
            ->join('questions', 'questions.id', '=', 'session_items.question_id')
            ->leftJoinSub(QuestionRevision::query()->studyAccess()->select('id', 'access', 'validity'), 'revision', 'revision.id', '=', 'session_items.revision_id')
            ->leftJoin('attempts', 'attempts.session_item_id', '=', 'session_items.id')
            ->select('session_items.position', 'session_items.state', 'session_items.marked')
            ->selectRaw(<<<'SQL'
                case when questions.visibility <> 'active' or revision.id is null or revision.validity <> 'valid'
                    or revision.access <> 'readable' or session_items.state = 'unavailable' then 'unavailable'
                    when attempts.outcome is null then 'blank' else attempts.outcome end as outcome
                SQL)
            ->orderBy('session_items.position')->get();
        $counts = $items->countBy('outcome');
        $correct = $counts->get('correct', 0);
        $answered = $items->whereIn('outcome', ['correct', 'incorrect']);
        $reviewable = $items->whereIn('state', ['answered', 'skipped'])->where('outcome', '<>', 'unavailable');

        return [
            'score' => [
                'correct' => $correct, 'answered' => $answered->count(),
                'blank' => $counts->get('blank', 0), 'unavailable' => $counts->get('unavailable', 0),
            ],
            'review_positions' => array_values($reviewable->pluck('position')->map(fn ($position): int => (int) $position)->all()),
            'marked_positions' => array_values($reviewable->where('marked', true)->pluck('position')->map(fn ($position): int => (int) $position)->all()),
        ];
    }

    public function submit(StudyActor $actor, string $publicId, int $expected, string $requestId, string $kind, ?string $selection, bool $marked = false): int
    {
        Validator::make(['kind' => $kind, 'selection' => $selection], [
            'kind' => ['required', Rule::in(['selected', 'unknown'])],
            'selection' => $kind === 'selected' ? ['required', 'uuid'] : ['prohibited'],
        ], [
            'selection.required' => __('Selecione uma alternativa, deixe em branco ou use “Não sei”.'),
        ])->validate();

        return $this->mutate($actor, $publicId, $expected, $requestId, 'submit', [$kind, $selection], $marked,
            function (StudySession $session, SessionItem $item, Question $question, QuestionRevision $revision, CarbonImmutable $now) use ($kind, $selection, $marked): string {
                abort_unless($item->state === 'pending', 409);
                if (! $this->available($question, $revision)) {
                    $item->forceFill(['state' => 'unavailable'])->save();

                    return 'unavailable';
                }

                $option = $selection === null ? null : $revision->options()->where('public_id', $selection)->first();
                if ($kind === 'selected' && $option === null) {
                    throw ValidationException::withMessages(['selection' => __('Selecione uma alternativa desta questão.')]);
                }

                $attempt = new Attempt;
                $attempt->forceFill([
                    'public_id' => (string) Str::uuid(), 'session_item_id' => $item->id,
                    'question_id' => $question->id, 'revision_id' => $revision->id, 'option_id' => $option?->id,
                    'kind' => $kind, 'outcome' => $option?->is_correct ? 'correct' : 'incorrect',
                    'learning_generation' => $revision->learning_generation,
                    'current_generation_at_accept' => $question->learning_generation,
                    'effective_at' => $now,
                ])->save();
                $item->forceFill(['state' => 'answered', 'marked' => $marked])->save();
                if ($session->user_id !== null) {
                    $this->agenda->record($session->user_id, $attempt, $question);
                }

                return 'answered';
            });
    }

    public function advance(StudyActor $actor, string $publicId, int $expected, string $requestId, bool $skip = false, bool $marked = false): int
    {
        return $this->mutate($actor, $publicId, $expected, $requestId, 'advance', [$skip], $marked,
            function (StudySession $session, SessionItem $item, Question $question, QuestionRevision $revision, CarbonImmutable $now) use ($skip, $marked): string {
                if (! $this->available($question, $revision) && $item->state === 'pending') {
                    $item->forceFill(['state' => 'unavailable'])->save();
                }
                if ($item->state === 'pending') {
                    abort_unless($skip, 409);
                    $item->forceFill(['state' => 'skipped', 'marked' => $marked])->save();
                } elseif ($skip && $item->state !== 'unavailable') {
                    abort(409);
                }

                if ($session->cursor >= $session->item_count) {
                    $session->forceFill(['status' => 'finalized', 'finalized_at' => $now])->save();
                } else {
                    $session->forceFill(['cursor' => $session->cursor + 1])->save();
                }

                return $item->state;
            });
    }

    /**
     * @param  list<string|bool|null>  $intent
     * @param  Closure(StudySession, SessionItem, Question, QuestionRevision, CarbonImmutable): string  $operation
     */
    private function mutate(StudyActor $actor, string $publicId, int $expected, string $requestId, string $name, array $intent, bool $marked, Closure $operation): int
    {
        Validator::make(['request_id' => $requestId], ['request_id' => ['required', 'uuid']])->validate();
        // Preserve the original payload hash for unmarked submissions.
        if ($marked) {
            $intent[] = true;
        }
        $hash = hash('sha256', json_encode([$publicId, $expected, $intent], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $publicId, $expected, $requestId, $name, $hash, $operation): int {
            $actor->lock();
            $session = $this->session($publicId, $actor);
            $key = ['owner_key' => $actor->key(), 'operation' => $name, 'request_id' => $requestId];
            $existing = DB::table('study_intentions')->where($key)->first();
            if ($existing !== null) {
                abort_unless(hash_equals($existing->payload_hash, $hash), 409);

                return $session->cursor;
            }

            // Uma aba antiga deve atualizar a tela terminal sem aceitar outra resposta.
            if (in_array($session->status, ['abandoned', 'expired'], true)) {
                return $session->cursor;
            }
            abort_unless($session->status === 'active' && $session->cursor === $expected, 409);
            [$session, $item, $question, $revision, $now] = $this->lockedContext($session);
            if ($this->expireIfDue($session, $now)) {
                $result = 'expired';
            } else {
                $result = $operation($session, $item, $question, $revision, $now);
            }

            DB::table('study_intentions')->insert($key + [
                'session_id' => $session->id, 'payload_hash' => $hash, 'result_kind' => $result, 'created_at' => $now,
            ]);

            return $session->cursor;
        }, 3);
    }

    private function expireIfDue(StudySession $session, CarbonImmutable $now): bool
    {
        if ($session->status !== 'active' || $session->expires_at === null || $now->lt($session->expires_at)) {
            return false;
        }

        $session->forceFill(['status' => 'expired', 'finalized_at' => $now])->save();

        return true;
    }

    private function session(string $publicId, StudyActor $actor): StudySession
    {
        $session = StudySession::query()->whereIn('mode', ['practice', 'review'])->where('public_id', $publicId)->firstOrFail();
        abort_unless($actor->owns($session), 404);

        return $session;
    }

    /** @return array{StudySession, SessionItem, Question, QuestionRevision, CarbonImmutable} */
    private function lockedContext(StudySession $session, ?int $position = null): array
    {
        $item = $session->items()->where('position', $position ?? $session->cursor)->firstOrFail();
        $question = Question::query()->whereKey($item->question_id)->lock('FOR SHARE')->firstOrFail();
        $revision = QuestionRevision::query()->whereKey($item->revision_id)->lock('FOR SHARE')->firstOrFail();
        $locked = StudySession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
        $item = $locked->items()->whereKey($item->id)->lockForUpdate()->firstOrFail();
        /** @var stdClass $clock */
        $clock = DB::selectOne('select clock_timestamp() as decision_at');

        return [$locked, $item, $question, $revision, CarbonImmutable::parse($clock->decision_at)];
    }

    private function available(Question $question, QuestionRevision $revision): bool
    {
        return $question->visibility === 'active' && $revision->status === 'published'
            && $revision->validity === 'valid' && $revision->access === 'readable' && $revision->availableForStudy();
    }
}
