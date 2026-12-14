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
        if (DB::table('review_events')->where('attempt_id', $attempt->id)->exists()) {
            return;
        }
        $sequence = $this->nextSequence($userId);
        DB::table('review_events')->insert([
            'attempt_id' => $attempt->id, 'user_id' => $userId, 'question_id' => $question->id, 'sequence' => $sequence,
        ]);

        $card = DB::table('review_cards')->where('user_id', $userId)->where('question_id', $question->id)->first();
        if ($card === null || (int) $card->reconciled_state_version !== $question->content_state_version) {
            $this->rebuild($userId, $question);

            return;
        }

        if ($attempt->learning_generation !== $attempt->current_generation_at_accept
            || ! in_array($attempt->outcome, ['correct', 'incorrect'], true) || $card->suspended_at !== null) {
            return;
        }

        $due = $card->due_at === null ? null : CarbonImmutable::parse($card->due_at);
        [$stage, $next] = $this->schedule->apply($card->stage, $due, $attempt->outcome, $attempt->effective_at);
        DB::table('review_cards')->where('user_id', $userId)->where('question_id', $question->id)
            ->update(['stage' => $stage, 'due_at' => $this->date($next)]);
    }

    /** @return LengthAwarePaginator<int, stdClass> */
    public function queue(User $user): LengthAwarePaginator
    {
        return $this->currentCards($user)
            ->select('questions.public_id', 'question_revisions.stem_md as prompt', 'review_cards.due_at', 'review_cards.stage', 'review_cards.suspended_at')
            ->selectRaw('review_cards.due_at <= ? as is_due', [now()])
            ->orderByRaw('review_cards.suspended_at IS NOT NULL')->orderBy('review_cards.due_at')->orderBy('questions.id')->paginate(20);
    }

    /** @return list<int> */
    public function dueQuestions(User $user): array
    {
        return array_values($this->currentCards($user)->whereNull('review_cards.suspended_at')
            ->where('review_cards.due_at', '<=', now())->orderBy('review_cards.due_at')
            ->orderBy('questions.id')->limit(10)->pluck('review_cards.question_id')->map(fn ($id): int => (int) $id)->all());
    }

    /** @return array{due: int, next: ?CarbonImmutable} */
    public function availability(User $user): array
    {
        $now = now();
        $summary = $this->currentCards($user)->whereNull('review_cards.suspended_at')->selectRaw(
            'count(*) filter (where review_cards.due_at <= ?) as due, min(review_cards.due_at) filter (where review_cards.due_at > ?) as next',
            [$now, $now],
        )->first();

        return [
            'due' => (int) ($summary->due ?? 0),
            'next' => isset($summary->next) ? CarbonImmutable::parse($summary->next)->setTimezone($user->timezone) : null,
        ];
    }

    private function currentCards(User $user): Builder
    {
        return DB::table('review_cards')->where('review_cards.user_id', $user->id)
            ->join('questions', 'questions.id', '=', 'review_cards.question_id')
            ->join('question_revisions', 'question_revisions.id', '=', 'questions.current_revision_id')
            ->whereColumn('review_cards.reconciled_state_version', 'questions.content_state_version')
            ->where('questions.visibility', 'active')->where('question_revisions.validity', 'valid')
            ->when(! QuestionRevision::allowsLocalContent(), fn (Builder $query) => $query->where('question_revisions.license_code', '<>', 'pending'))
            ->where('question_revisions.access', 'readable')->whereNotNull('review_cards.due_at');
    }

    public function suspend(User $user, Question $question, bool $suspend): void
    {
        DB::transaction(function () use ($user, $question, $suspend): void {
            $actor = $this->lock($user);
            $question = Question::query()->whereKey($question->id)->lock('FOR SHARE')->firstOrFail();
            $this->rebuild($actor->id, $question);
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
            foreach ($questions as $question) {
                $this->rebuild($actor->id, $question);
            }

            return $stale->exists();
        }, 3);
    }

    private function stale(int $userId): Builder
    {
        return DB::table('review_events')->where('review_events.user_id', $userId)
            ->join('questions', 'questions.id', '=', 'review_events.question_id')
            ->leftJoin('review_cards', fn ($join) => $join->on('review_cards.user_id', '=', 'review_events.user_id')
                ->on('review_cards.question_id', '=', 'review_events.question_id'))
            ->whereRaw('review_cards.reconciled_state_version IS DISTINCT FROM questions.content_state_version');
    }

    private function rebuild(int $userId, Question $question): void
    {
        $events = DB::table('review_events')->where('review_events.user_id', $userId)->where('review_events.question_id', $question->id)
            ->join('attempts', 'attempts.id', '=', 'review_events.attempt_id')
            ->join('question_revisions', 'question_revisions.id', '=', 'attempts.revision_id')
            ->selectRaw(<<<'SQL'
                review_events.sequence, attempts.effective_at, attempts.current_generation_at_accept AS generation,
                CASE WHEN attempts.learning_generation = attempts.current_generation_at_accept
                    AND question_revisions.validity = 'valid' AND question_revisions.access = 'readable'
                    THEN attempts.outcome END AS kind
                SQL);
        $manual = DB::table('review_actions')->where('user_id', $userId)->where('question_id', $question->id)
            ->select('sequence', 'effective_at', 'generation', 'kind');
        $publications = $question->revisions()->where('status', 'published')->groupBy('learning_generation')
            ->selectRaw('learning_generation, min(published_at) as first_publication')
            ->pluck('first_publication', 'learning_generation');
        $stage = null;
        $due = null;
        $suspended = null;
        $generation = 0;

        foreach (DB::query()->fromSub($events->unionAll($manual), 'ledger')->orderBy('sequence')->cursor() as $event) {
            [$stage, $due] = $this->schedule->normalize($stage, $due, $generation, (int) $event->generation, $publications->all());
            $generation = (int) $event->generation;
            $when = CarbonImmutable::parse($event->effective_at)->utc();
            if ($event->kind === 'suspend' || $event->kind === 'reactivate') {
                $suspended = $event->kind === 'suspend' ? $when : null;
            } elseif ($question->visibility === 'active' && $suspended === null && in_array($event->kind, ['correct', 'incorrect'], true)) {
                [$stage, $due] = $this->schedule->apply($stage, $due, $event->kind, $when);
            }
        }

        [$stage, $due] = $this->schedule->normalize($stage, $due, $generation, $question->learning_generation, $publications->all());
        DB::table('review_cards')->updateOrInsert(['user_id' => $userId, 'question_id' => $question->id], [
            'learning_generation' => $question->learning_generation, 'reconciled_state_version' => $question->content_state_version,
            'stage' => $stage, 'due_at' => $due === null ? null : $this->date($due),
            'suspended_at' => $suspended === null ? null : $this->date($suspended),
        ]);
    }

    private function nextSequence(int $userId): int
    {
        return (int) DB::scalar('update users set review_sequence = review_sequence + 1 where id = ? returning review_sequence', [$userId]);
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
