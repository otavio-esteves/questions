<?php

namespace App\Actions\Exam;

use App\Actions\Practice\PracticeQuestionView;
use App\Actions\Review\ReviewAgenda;
use App\Editorial\EditorialMedia;
use App\Models\Attempt;
use App\Models\GuestActor;
use App\Models\Option;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\SessionItem;
use App\Models\StudySession;
use App\Models\User;
use App\Study\StudyActor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * @phpstan-type Counts array{total:int,correct:int,incorrect:int,blank:int,invalid:int}
 * @phpstan-type Context array{StudySession, Collection<int, SessionItem>, Collection<int, Question>, Collection<int, QuestionRevision>, CarbonImmutable}
 * @phpstan-type ExamView array{phase:string,position:int,total:int,items:list<array{position:int,state:string,marked:bool,outcome?:string}>,remaining_ms?:?int,version?:int,marked?:bool,selection?:?string,stem?:string,options?:list<array{id:string,text:string,correct?:bool,explanation?:string}>,original?:Counts,current?:Counts,as_of?:CarbonImmutable,outcome?:string,question_id?:string,explanation?:string,revision?:int,reference_title?:string,paper_locator?: string, reference_locator?:string,attribution?:string,prompt_media?:list<string>, prompt_images?:array<string, array{width:int, height:int, attribution:string}>,prompt_credits?:list<string>,feedback_media?:list<string>, feedback_images?:array<string, array{width:int, height:int, attribution:string}>,feedback_credits?:list<string>,feedback_kind?:string}
 */
final class ExamSession
{
    public function __construct(private readonly ReviewAgenda $agenda) {}

    public function position(StudyActor $actor, string $id): int
    {
        return $this->session($actor, $id)->cursor;
    }

    /** @return ExamView */
    public function view(StudyActor $actor, string $id, int $position, bool $correction = false, bool $rememberPosition = false): array
    {
        return DB::transaction(function () use ($actor, $id, $position, $correction, $rememberPosition): array {
            $actor->lock();
            $context = $this->context($this->session($actor, $id));
            [$session, $items, $questions, $revisions, $now] = $context;
            $item = $items->firstWhere('position', $position);
            abort_if($item === null, 404);
            $this->expire($context);
            $revision = $revisions->get($item->revision_id) ?? throw new \LogicException('Revisão pinada ausente.');
            $question = $questions->get($item->question_id) ?? throw new \LogicException('Questão pinada ausente.');
            $available = $this->available($question, $revision);
            $base = ['position' => $position, 'total' => $session->item_count, 'items' => array_values($items->map(fn (SessionItem $entry): array => [
                'position' => $entry->position, 'state' => $this->answerState($entry, $questions, $revisions), 'marked' => $entry->marked,
            ])->all())];

            if ($session->status !== 'active') {
                [$scores, $outcomes] = $this->scores($session, $items, $questions, $revisions);
                $scores['as_of'] = $now;
                $base['items'] = array_map(fn (array $entry): array => $entry + [
                    'outcome' => $outcomes[$entry['position']] ?? 'invalid',
                ], $base['items']);
                if (! $correction) {
                    return $base + ['phase' => 'result'] + $scores;
                }

                $attempt = $item->attempt()->firstOrFail();
                if (! $available || $attempt->outcome === 'invalid') {
                    return $base + ['phase' => 'correction', 'outcome' => 'invalid'] + $scores;
                }

                $feedback = PracticeQuestionView::feedback($revision, $attempt->option_id);
                $feedback['selection'] = $feedback['selected'];
                unset($feedback['selected']);

                return $base + [
                    'phase' => 'correction', 'outcome' => $attempt->outcome, 'question_id' => $question->public_id,
                ] + $scores + $feedback + PracticeQuestionView::prompt($revision, (int) ($session->filters['paper_type'] ?? 1));
            }

            if ($rememberPosition && ! $correction && $session->cursor !== $position) {
                $session->forceFill(['cursor' => $position])->save();
            }

            $current = $base + [
                'phase' => $available ? 'active' : 'unavailable', 'version' => $item->version, 'marked' => $item->marked,
                'remaining_ms' => $session->expires_at === null ? null : (int) $now->diffInMilliseconds($session->expires_at),
            ];
            if (! $available) {
                return $current;
            }

            $options = $revision->options()->get(['id', 'public_id', 'text_md']);

            $prompt = PracticeQuestionView::prompt($revision, (int) ($session->filters['paper_type'] ?? 1));

            return $current + [
                'selection' => $options->firstWhere('id', $item->selected_option_id)?->public_id,
                'options' => array_values($options->map(fn (Option $option): array => [
                    'id' => $option->public_id, 'text' => $option->text_md,
                ])->all()),
            ] + $prompt;
        }, 3);
    }

    public function save(StudyActor $actor, string $id, int $position, int $version, ?string $selection, bool $marked, string $requestId, bool $advance = false): string
    {
        Validator::make(['request_id' => $requestId, 'selection' => $selection], [
            'request_id' => ['required', 'uuid'], 'selection' => ['nullable', 'uuid'],
        ])->validate();
        $payload = [$id, $position, $version, $selection, $marked];
        if ($advance) {
            $payload[] = true;
        }
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $id, $position, $version, $selection, $marked, $requestId, $hash, $advance): string {
            $actor->lock();
            $session = $this->session($actor, $id);
            $key = ['owner_key' => $actor->key(), 'operation' => 'exam.save', 'request_id' => $requestId];
            $record = DB::table('study_intentions')->where($key)->first();
            if ($record !== null) {
                abort_unless(hash_equals($record->payload_hash, $hash), 409);

                return $record->result_kind;
            }

            $context = $this->context($session);
            [$session, $items, $questions, $revisions, $now] = $context;
            if ($this->expire($context)) {
                $result = 'expired';
            } else {
                if ($session->status !== 'active') {
                    return 'closed';
                }

                $item = $items->firstWhere('position', $position);
                abort_if($item === null, 404);
                if ($item->version !== $version) {
                    return 'conflict';
                }

                $question = $questions->get($item->question_id) ?? throw new \LogicException('Questão pinada ausente.');
                $revision = $revisions->get($item->revision_id) ?? throw new \LogicException('Revisão pinada ausente.');
                if (! $this->available($question, $revision)) {
                    return 'unavailable';
                }

                $optionId = $selection === null ? null : $revision->options()->where('public_id', $selection)->value('id');
                if ($selection !== null && $optionId === null) {
                    throw ValidationException::withMessages(['selection' => __('Selecione uma alternativa desta questão.')]);
                }

                $item->forceFill([
                    'selected_option_id' => $optionId, 'marked' => $marked, 'version' => $version + 1, 'saved_at' => $now,
                ])->save();
                $session->forceFill(['cursor' => $advance ? min($position + 1, $session->item_count) : $position])->save();
                $result = 'saved';
            }

            DB::table('study_intentions')->insert($key + [
                'session_id' => $session->id, 'payload_hash' => $hash, 'result_kind' => $result, 'created_at' => $now,
            ]);

            return $result;
        }, 3);
    }

    public function finalize(StudyActor $actor, string $id, bool $confirmBlanks): string
    {
        return DB::transaction(function () use ($actor, $id, $confirmBlanks): string {
            $actor->lock();
            $context = $this->context($this->session($actor, $id));
            [$session, $items, $questions, $revisions] = $context;
            if ($this->expire($context) || $session->status !== 'active') {
                return 'result';
            }

            if (! $confirmBlanks && $items->contains(fn (SessionItem $item): bool => $this->answerState($item, $questions, $revisions) === 'blank')) {
                return 'confirm';
            }

            $this->finish($context, 'finalized');

            return 'result';
        }, 3);
    }

    public function expireDue(?int $ownerId, int $sessionId, ?int $guestId = null): void
    {
        DB::transaction(function () use ($ownerId, $sessionId, $guestId): void {
            if ($ownerId !== null) {
                $owner = User::query()->whereKey($ownerId)->lockForUpdate()->first();
                if (! $owner?->isActive() || ! $owner->hasVerifiedEmail()) {
                    return;
                }
            } elseif ($guestId === null || ! GuestActor::query()->whereKey($guestId)->lockForUpdate()->first()?->expires_at->isFuture()) {
                return;
            }

            $session = StudySession::query()->whereKey($sessionId)->where('user_id', $ownerId)->where('guest_actor_id', $guestId)
                ->where('mode', 'exam')->where('status', 'active')->first();
            if ($session !== null) {
                $this->expire($this->context($session));
            }
        }, 3);
    }

    /** @param Context $context */
    private function expire(array $context): bool
    {
        [$session, , , , $now] = $context;
        if ($session->status === 'active' && $session->expires_at !== null && $now->gte($session->expires_at)) {
            $this->finish($context, 'expired');

            return true;
        }

        return false;
    }

    /** @param Context $context */
    private function finish(array $context, string $status): void
    {
        [$session, $items, $questions, $revisions, $now] = $context;
        $counts = $this->emptyCounts($session->item_count);
        $selected = $items->pluck('selected_option_id')->filter()->all();
        $keys = Option::query()->whereKey($selected)->pluck('is_correct', 'id');
        $attempts = [];

        foreach ($items as $item) {
            $question = $questions->get($item->question_id) ?? throw new \LogicException('Questão pinada ausente.');
            $revision = $revisions->get($item->revision_id) ?? throw new \LogicException('Revisão pinada ausente.');
            $outcome = match (true) {
                ! $this->available($question, $revision) => 'invalid',
                $item->selected_option_id === null => 'blank',
                $keys->get($item->selected_option_id) === true => 'correct',
                default => 'incorrect',
            };
            $counts[$outcome]++;
            $attempts[] = [
                'public_id' => (string) Str::uuid(), 'session_item_id' => $item->id, 'question_id' => $question->id,
                'revision_id' => $revision->id, 'option_id' => $item->selected_option_id,
                'kind' => $item->selected_option_id === null ? 'blank' : 'selected', 'outcome' => $outcome,
                'learning_generation' => $revision->learning_generation, 'current_generation_at_accept' => $question->learning_generation,
                'effective_at' => $now->format('Y-m-d H:i:s.uP'),
            ];
        }

        DB::table('attempts')->insert($attempts);
        if ($session->user_id !== null) {
            $recorded = Attempt::query()->whereIn('session_item_id', $items->modelKeys())->orderBy('id')->get();
            $this->agenda->recordBatch($session->user_id, array_values($recorded->all()), $questions->all());
        }
        DB::table('session_items')->where('session_id', $session->id)->update(['state' => 'finalized']);
        DB::table('exam_results')->insert($counts + ['session_id' => $session->id, 'finalized_at' => $now->format('Y-m-d H:i:s.uP')]);
        $session->forceFill(['status' => $status, 'finalized_at' => $now, 'expiry_retry_at' => null])->save();
    }

    /**
     * @param  Collection<int, SessionItem>  $items
     * @param  Collection<int, Question>  $questions
     * @param  Collection<int, QuestionRevision>  $revisions
     * @return array{array{original: Counts, current: Counts}, array<int, string>}
     */
    private function scores(StudySession $session, Collection $items, Collection $questions, Collection $revisions): array
    {
        $snapshot = DB::table('exam_results')->where('session_id', $session->id)->first();
        abort_if($snapshot === null, 404);
        $original = $this->emptyCounts($session->item_count);
        foreach (['correct', 'incorrect', 'blank', 'invalid'] as $outcome) {
            $original[$outcome] = (int) $snapshot->{$outcome};
        }

        $attempts = DB::table('attempts')->whereIn('session_item_id', $items->modelKeys())->pluck('outcome', 'session_item_id');
        $current = $this->emptyCounts($session->item_count);
        $outcomes = [];
        foreach ($items as $item) {
            $question = $questions->get($item->question_id) ?? throw new \LogicException('Questão pinada ausente.');
            $revision = $revisions->get($item->revision_id) ?? throw new \LogicException('Revisão pinada ausente.');
            $outcome = $this->available($question, $revision) ? $attempts->get($item->id) : 'invalid';
            if (in_array($outcome, ['correct', 'incorrect', 'blank', 'invalid'], true)) {
                $current[$outcome]++;
                $outcomes[$item->position] = $outcome;
            }
        }

        return [['original' => $original, 'current' => $current], $outcomes];
    }

    /** @return Counts */
    private function emptyCounts(int $total): array
    {
        return ['total' => $total, 'correct' => 0, 'incorrect' => 0, 'blank' => 0, 'invalid' => 0];
    }

    private function session(StudyActor $actor, string $id): StudySession
    {
        abort_if($actor->userId === null && ! config('questions.preview_papers'), 403);
        $session = StudySession::query()->where('mode', 'exam')->where('public_id', $id)->firstOrFail();
        abort_unless($actor->owns($session), 404);

        return $session;
    }

    /** @return Context */
    private function context(StudySession $session): array
    {
        $pinned = $session->items()->get(['id', 'question_id', 'revision_id']);
        $questions = Question::query()->whereKey($pinned->pluck('question_id')->all())->orderBy('id')->lock('FOR SHARE')->get()->keyBy('id');
        $revisions = QuestionRevision::query()->whereKey($pinned->pluck('revision_id')->all())->orderBy('id')->lock('FOR SHARE')->get()->keyBy('id');
        $required = $revisions->flatMap(fn (QuestionRevision $revision) => $revision->media_bindings['prompt'] ?? [])->unique()->values()->all();
        $available = EditorialMedia::available(array_values($required));
        foreach ($revisions as $revision) {
            $revision->setAttribute('study_available', $revision->availableForStudy($available));
        }
        $locked = StudySession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
        $items = $locked->items()->orderBy('id')->lockForUpdate()->get();
        /** @var stdClass $clock */
        $clock = DB::selectOne('select clock_timestamp() as decision_at');

        return [$locked, $items, $questions, $revisions, CarbonImmutable::parse($clock->decision_at)];
    }

    private function available(Question $question, QuestionRevision $revision): bool
    {
        return $question->visibility === 'active' && $revision->status === 'published'
            && $revision->validity === 'valid' && $revision->access === 'readable' && $revision->getAttribute('study_available') === true;
    }

    /**
     * @param  Collection<int, Question>  $questions
     * @param  Collection<int, QuestionRevision>  $revisions
     */
    private function answerState(SessionItem $item, Collection $questions, Collection $revisions): string
    {
        $question = $questions->get($item->question_id) ?? throw new \LogicException('Questão pinada ausente.');
        $revision = $revisions->get($item->revision_id) ?? throw new \LogicException('Revisão pinada ausente.');

        return match (true) {
            ! $this->available($question, $revision) => 'invalid',
            $item->selected_option_id === null => 'blank',
            default => 'answered',
        };
    }
}
