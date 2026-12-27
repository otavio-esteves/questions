<?php

namespace App\Actions\Review;

use App\Models\Attempt;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\User;
use App\Study\ReviewSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use stdClass;

final class ReviewAgenda
{
    public function __construct(private readonly ReviewSchedule $schedule) {}

    public function record(int $userId, Attempt $attempt, Question $question): void
    {
        $this->recordBatch($userId, [$attempt], [$question->id => $question]);
    }

    /**
     * O chamador mantém o bloqueio do titular e envia uma tentativa por questão na ordem do estudo.
     *
     * @param  list<Attempt>  $attempts
     * @param  array<int, Question>  $questions
     */
    public function recordBatch(int $userId, array $attempts, array $questions): void
    {
        $ids = array_map(fn (Attempt $attempt): int => $attempt->id, $attempts);
        $recorded = DB::table('review_events')->whereIn('attempt_id', $ids)
            ->pluck('attempt_id')->flip();
        $new = array_filter($attempts, fn (Attempt $attempt): bool => ! $recorded->has($attempt->id));
        if ($new === []) {
            return;
        }

        $count = count($new);
        $sequence = $this->nextSequence($userId, $count) - $count;
        $events = [];
        $answers = [];
        foreach ($new as $attempt) {
            $events[] = [
                'attempt_id' => $attempt->id, 'user_id' => $userId,
                'question_id' => $attempt->question_id, 'sequence' => ++$sequence,
            ];
            if (in_array($attempt->outcome, ['correct', 'incorrect'], true)) {
                $answers[$attempt->question_id] = $attempt;
            }
        }
        DB::table('review_events')->insert($events);
        if ($answers === []) {
            return;
        }

        $cards = DB::table('review_cards')->where('user_id', $userId)->whereIn('question_id', array_keys($answers))
            ->get()->keyBy('question_id');
        $rebuild = [];
        $updates = [];
        $local = QuestionRevision::allowsLocalContent();
        foreach ($answers as $id => $attempt) {
            $question = $questions[$id];
            $card = $cards->get($id);
            if ($card === null || $card->local_content !== $local || (int) $card->reconciled_state_version !== $question->content_state_version) {
                $rebuild[$id] = $question;

                continue;
            }
            if ($attempt->learning_generation !== $attempt->current_generation_at_accept || $card->suspended_at !== null) {
                continue;
            }

            $due = $card->due_at === null ? null : CarbonImmutable::parse($card->due_at);
            [$stage, $next] = $this->schedule->apply($card->stage, $due, $attempt->outcome, $attempt->effective_at);
            $updates[] = [
                'user_id' => $userId, 'question_id' => $id, 'learning_generation' => $question->learning_generation,
                'reconciled_state_version' => $question->content_state_version, 'stage' => $stage,
                'due_at' => $this->date($next), 'suspended_at' => null, 'local_content' => $local,
            ];
        }

        DB::table('review_cards')->upsert($updates, ['user_id', 'question_id']);
        $this->rebuild($userId, $rebuild);
    }

    /** @return LengthAwarePaginator<int, stdClass> */
    public function queue(User $user): LengthAwarePaginator
    {
        return $this->currentCards($user->id)
            ->join('revision_prompts', 'revision_prompts.revision_id', '=', 'question_revisions.id')
            ->select('questions.public_id', 'revision_prompts.prompt', 'review_cards.due_at', 'review_cards.stage', 'review_cards.suspended_at')
            ->selectRaw('review_cards.due_at <= ? as is_due', [now()])
            ->orderByRaw('review_cards.suspended_at IS NOT NULL')->orderBy('review_cards.due_at')->orderBy('questions.id')->paginate(20);
    }

    /** @return list<int> */
    public function dueQuestions(int $userId): array
    {
        return array_values($this->currentCards($userId)->whereNull('review_cards.suspended_at')
            ->where('review_cards.due_at', '<=', now())->orderBy('review_cards.due_at')
            ->orderBy('questions.id')->limit(10)->pluck('review_cards.question_id')->map(fn ($id): int => (int) $id)->all());
    }

    /** @return array{due: int, next: ?CarbonImmutable} */
    public function availability(User $user): array
    {
        $now = now();
        $summary = $this->currentCards($user->id)->whereNull('review_cards.suspended_at')->selectRaw(
            'count(*) filter (where review_cards.due_at <= ?) as due, min(review_cards.due_at) filter (where review_cards.due_at > ?) as next',
            [$now, $now],
        )->first();

        return [
            'due' => (int) ($summary->due ?? 0),
            'next' => isset($summary->next) ? CarbonImmutable::parse($summary->next)->setTimezone($user->timezone) : null,
        ];
    }

    private function currentCards(int $userId): Builder
    {
        return QuestionRevision::query()->eligible()
            ->join('questions', 'questions.current_revision_id', '=', 'question_revisions.id')
            ->join('review_cards', 'review_cards.question_id', '=', 'questions.id')
            ->where('review_cards.user_id', $userId)
            ->where('review_cards.local_content', QuestionRevision::allowsLocalContent())
            ->whereColumn('review_cards.reconciled_state_version', 'questions.content_state_version')
            ->whereNotNull('review_cards.due_at')->toBase();
    }

    public function suspend(User $user, Question $question, bool $suspend): void
    {
        DB::transaction(function () use ($user, $question, $suspend): void {
            $actor = $this->lock($user);
            $question = Question::query()->whereKey($question->id)->lock('FOR SHARE')->firstOrFail();
            $this->rebuild($actor->id, [$question->id => $question]);
            $card = DB::table('review_cards')->where('user_id', $actor->id)->where('question_id', $question->id)->first();
            abort_unless($card !== null && $card->due_at !== null && $question->visibility === 'active', 404);
            if (($card->suspended_at !== null) === $suspend) {
                return;
            }

            $time = CarbonImmutable::parse((string) DB::scalar('select clock_timestamp()'));
            DB::table('review_actions')->insert([
                'user_id' => $actor->id, 'question_id' => $question->id, 'sequence' => $this->nextSequence($actor->id),
                'generation' => $question->learning_generation, 'kind' => $suspend ? 'suspend' : 'reactivate',
                'effective_at' => $this->date($time),
            ]);
            DB::table('review_cards')->where('user_id', $actor->id)->where('question_id', $question->id)
                ->update(['suspended_at' => $suspend ? $this->date($time) : null]);
        }, 3);
    }

    public function refresh(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $actor = $this->lock($user);
            $stale = $this->stale($actor->id);
            $ids = (clone $stale)->distinct()->orderBy('questions.id')->limit(100)->pluck('questions.id')->all();

            $questions = Question::query()->whereKey($ids)->orderBy('id')->lock('FOR SHARE')->get();
            $this->rebuild($actor->id, $questions->keyBy('id')->all());

            return $stale->exists();
        }, 3);
    }

    private function stale(int $userId): Builder
    {
        return DB::table('review_events')->where('review_events.user_id', $userId)
            ->join('attempts', 'attempts.id', '=', 'review_events.attempt_id')
            ->whereIn('attempts.outcome', ['correct', 'incorrect'])
            ->join('questions', 'questions.id', '=', 'review_events.question_id')
            ->leftJoin('review_cards', fn ($join) => $join->on('review_cards.user_id', '=', 'review_events.user_id')
                ->on('review_cards.question_id', '=', 'review_events.question_id'))
            ->where(fn (Builder $query) => $query
                ->whereRaw('review_cards.reconciled_state_version IS DISTINCT FROM questions.content_state_version')
                ->orWhereRaw('review_cards.local_content IS DISTINCT FROM cast(? as boolean)', [QuestionRevision::allowsLocalContent()]));
    }

    /** @param array<int, Question> $questions */
    private function rebuild(int $userId, array $questions): void
    {
        if ($questions === []) {
            return;
        }

        $ids = array_keys($questions);
        $local = QuestionRevision::allowsLocalContent();
        $events = DB::table('review_events')->where('review_events.user_id', $userId)->whereIn('review_events.question_id', $ids)
            ->join('attempts', 'attempts.id', '=', 'review_events.attempt_id')
            ->join('question_revisions', 'question_revisions.id', '=', 'attempts.revision_id')
            ->whereIn('attempts.outcome', ['correct', 'incorrect'])
            ->selectRaw(<<<'SQL'
                review_events.question_id, review_events.sequence, attempts.effective_at, attempts.current_generation_at_accept AS generation,
                CASE WHEN attempts.learning_generation = attempts.current_generation_at_accept
                    AND question_revisions.validity = 'valid' AND question_revisions.access = 'readable'
                    AND (cast(? as boolean) OR question_revisions.license_code <> 'pending')
                    THEN attempts.outcome END AS kind
                SQL, [$local]);
        $manual = DB::table('review_actions')->where('user_id', $userId)->whereIn('question_id', $ids)
            ->select('question_id', 'sequence', 'effective_at', 'generation', 'kind');
        $publications = DB::table('question_revisions')->whereIn('question_id', $ids)->where('status', 'published')
            ->groupBy('question_id', 'learning_generation')
            ->selectRaw('question_id, learning_generation, min(published_at) as first_publication');
        $dates = [];
        foreach ($publications->cursor() as $publication) {
            $dates[$publication->question_id][$publication->learning_generation] = $publication->first_publication;
        }

        $states = [];
        $ledger = DB::query()->fromSub($events->unionAll($manual), 'ledger')->orderBy('sequence');
        foreach ($ledger->cursor() as $event) {
            $id = $event->question_id;
            [$stage, $due, $generation, $suspended] = $states[$id] ?? [null, null, 0, null];
            [$stage, $due] = $this->schedule->normalize($stage, $due, $generation, (int) $event->generation, $dates[$id] ?? []);
            $when = CarbonImmutable::parse($event->effective_at)->utc();
            if ($event->kind === 'suspend' || $event->kind === 'reactivate') {
                $suspended = $event->kind === 'suspend' ? $when : null;
            } elseif ($questions[$id]->visibility === 'active' && $suspended === null && in_array($event->kind, ['correct', 'incorrect'], true)) {
                [$stage, $due] = $this->schedule->apply($stage, $due, $event->kind, $when);
            }
            $states[$id] = [$stage, $due, (int) $event->generation, $suspended];
        }

        $cards = [];
        foreach ($questions as $id => $question) {
            [$stage, $due, $generation, $suspended] = $states[$id] ?? [null, null, 0, null];
            [$stage, $due] = $this->schedule->normalize($stage, $due, $generation, $question->learning_generation, $dates[$id] ?? []);
            $cards[] = [
                'user_id' => $userId, 'question_id' => $id, 'learning_generation' => $question->learning_generation,
                'reconciled_state_version' => $question->content_state_version, 'stage' => $stage,
                'local_content' => $local,
                'due_at' => $due === null ? null : $this->date($due),
                'suspended_at' => $suspended === null ? null : $this->date($suspended),
            ];
        }
        DB::table('review_cards')->upsert($cards, ['user_id', 'question_id']);
    }

    private function nextSequence(int $userId, int $count = 1): int
    {
        return (int) DB::scalar('update users set review_sequence = review_sequence + ? where id = ? returning review_sequence', [$count, $userId]);
    }

    private function lock(User $actor): User
    {
        $user = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
        abort_unless($user->hasVerifiedEmail() && $user->isActive(), 403);

        return $user;
    }

    private function date(CarbonImmutable $time): string
    {
        return $time->utc()->format('Y-m-d H:i:s.uP');
    }
}
