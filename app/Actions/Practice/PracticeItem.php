<?php

namespace App\Actions\Practice;

use App\Actions\Review\ReviewAgenda;
use App\Editorial\EditorialMedia;
use App\Models\Attempt;
use App\Models\Option;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\SessionItem;
use App\Models\StudySession;
use App\Study\StudyActor;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * @phpstan-type OptionView array{id: string, text: string, correct?: bool, explanation?: string}
 * @phpstan-type PracticeView array{phase: string, position: int, total: int, cursor: int, type?: string, stem?: string, topic?: string, options?: list<OptionView>, revision?: int, kind?: string, outcome?: string, explanation?: string, reference_title?: string, reference_locator?: string, selected?: ?string, question_id?: string, prompt_media?: list<string>, feedback_media?: list<string>, score?: array{correct: int, answered: int, blank: int, unavailable: int}}
 */
final class PracticeItem
{
    public function __construct(private readonly ReviewAgenda $agenda) {}

    /** @return Collection<int, StudySession> */
    public function activeSessions(StudyActor $actor): Collection
    {
        return StudySession::query()->whereIn('mode', ['practice', 'review'])->where('status', 'active')
            ->where('user_id', $actor->userId)->where('guest_actor_id', $actor->guestId)
            ->where('expires_at', '>', now())->latest('id')->limit(6)
            ->get(['id', 'public_id', 'mode', 'cursor', 'item_count', 'started_at']);
    }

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
    public function view(StudyActor $actor, string $publicId, ?int $position = null): array
    {
        return DB::transaction(function () use ($actor, $publicId, $position): array {
            $actor->lock();
            $session = $this->session($publicId, $actor);
            $position ??= $session->cursor;
            abort_unless($position >= 1 && $position <= $session->cursor, 404);
            $base = ['position' => $position, 'total' => $session->item_count, 'cursor' => $session->cursor];
            if ($session->status !== 'active') {
                return ['phase' => $session->status] + $base + ($session->status === 'finalized' ? ['score' => $this->score($session)] : []);
            }

            [$session, $item, $question, $revision, $now] = $this->lockedContext($session, $position);
            if ($session->expires_at !== null && $now->gte($session->expires_at)) {
                return ['phase' => 'expired'] + $base;
            }

            if (! $this->available($question, $revision) || $item->state === 'unavailable') {
                return ['phase' => 'unavailable'] + $base;
            }

            $prompt = $base + [
                'type' => $revision->type, 'stem' => $revision->stem_md,
                'topic' => $revision->taxonomy_snapshot['topic']['label'], 'revision' => $revision->revision_no,
                'prompt_media' => EditorialMedia::available($revision->media_bindings['prompt'] ?? []),
            ];

            if ($item->state === 'skipped') {
                return ['phase' => 'skipped'] + $prompt;
            }

            if ($item->state !== 'answered') {
                $options = $revision->options()->get(['public_id', 'text_md'])
                    ->map(fn (Option $option): array => ['id' => $option->public_id, 'text' => $option->text_md])->all();

                return ['phase' => 'pending', 'options' => array_values($options)] + $prompt;
            }

            $attempt = $item->attempt()->firstOrFail();
            $options = $revision->options()->get();
            $chosen = $options->firstWhere('id', $attempt->option_id);

            return [
                'phase' => 'answered', 'kind' => $attempt->kind, 'outcome' => $attempt->outcome, 'selected' => $chosen?->public_id,
                'feedback_media' => EditorialMedia::available($revision->media_bindings['feedback'] ?? []),
                'question_id' => $question->public_id,
                'explanation' => $revision->explanation_md, 'reference_title' => $revision->reference_title,
                'reference_locator' => $revision->reference_locator,
                'options' => array_values($options->map(fn (Option $option): array => [
                    'id' => $option->public_id, 'text' => $option->text_md,
                    'correct' => $option->is_correct, 'explanation' => $option->explanation_md,
                ])->all()),
            ] + $prompt;
        }, 3);
    }

    /** @return array{correct: int, answered: int, blank: int, unavailable: int} */
    private function score(StudySession $session): array
    {
        $items = DB::table('session_items')->where('session_items.session_id', $session->id)
            ->join('questions', 'questions.id', '=', 'session_items.question_id')
            ->join('question_revisions', 'question_revisions.id', '=', 'session_items.revision_id')
            ->leftJoin('attempts', 'attempts.session_item_id', '=', 'session_items.id')
            ->selectRaw(<<<'SQL'
                case when questions.visibility <> 'active' or question_revisions.validity <> 'valid'
                    or question_revisions.access <> 'readable' or session_items.state = 'unavailable' then 'unavailable'
                    when attempts.outcome is null then 'blank' else attempts.outcome end as outcome
                SQL);
        $counts = DB::query()->fromSub($items, 'items')->selectRaw('outcome, count(*) as total')->groupBy('outcome')->pluck('total', 'outcome');
        $correct = (int) $counts->get('correct', 0);

        return [
            'correct' => $correct, 'answered' => $correct + (int) $counts->get('incorrect', 0),
            'blank' => (int) $counts->get('blank', 0), 'unavailable' => (int) $counts->get('unavailable', 0),
        ];
    }

    public function submit(StudyActor $actor, string $publicId, int $expected, string $requestId, string $kind, ?string $selection): int
    {
        Validator::make(['kind' => $kind, 'selection' => $selection], [
            'kind' => ['required', Rule::in(['selected', 'unknown'])],
            'selection' => $kind === 'selected' ? ['required', 'uuid'] : ['prohibited'],
        ])->validate();

        return $this->mutate($actor, $publicId, $expected, $requestId, 'submit', [$kind, $selection],
            function (StudySession $session, SessionItem $item, Question $question, QuestionRevision $revision, CarbonImmutable $now) use ($kind, $selection): string {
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
                $item->forceFill(['state' => 'answered'])->save();
                if ($session->user_id !== null) {
                    $this->agenda->record($session->user_id, $attempt, $question);
                }

                return 'answered';
            });
    }

    public function advance(StudyActor $actor, string $publicId, int $expected, string $requestId, bool $skip = false): int
    {
        return $this->mutate($actor, $publicId, $expected, $requestId, 'advance', [$skip],
            function (StudySession $session, SessionItem $item, Question $question, QuestionRevision $revision, CarbonImmutable $now) use ($skip): string {
                if (! $this->available($question, $revision) && $item->state === 'pending') {
                    $item->forceFill(['state' => 'unavailable'])->save();
                }
                if ($item->state === 'pending') {
                    abort_unless($skip, 409);
                    $item->forceFill(['state' => 'skipped'])->save();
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
    private function mutate(StudyActor $actor, string $publicId, int $expected, string $requestId, string $name, array $intent, Closure $operation): int
    {
        Validator::make(['request_id' => $requestId], ['request_id' => ['required', 'uuid']])->validate();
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

            abort_unless($session->status === 'active' && $session->cursor === $expected, 409);
            [$session, $item, $question, $revision, $now] = $this->lockedContext($session);
            if ($session->expires_at !== null && $now->gte($session->expires_at)) {
                $session->forceFill(['status' => 'expired', 'finalized_at' => $now])->save();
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
            && $revision->validity === 'valid' && $revision->access === 'readable';
    }
}
