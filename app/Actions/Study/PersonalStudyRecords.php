<?php

namespace App\Actions\Study;

use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use stdClass;

final class PersonalStudyRecords
{
    private const PRACTICE_AVAILABLE = <<<'SQL'
        questions.visibility = 'active' AND EXISTS (
            SELECT 1 FROM question_revisions AS current_revision
            WHERE current_revision.id = questions.current_revision_id
                AND current_revision.status = 'published'
                AND current_revision.validity = 'valid' AND current_revision.access = 'readable'
                AND (cast(? as boolean) OR current_revision.license_code <> 'pending')
        ) AS can_practice
        SQL;

    /** @return LengthAwarePaginator<int, stdClass> */
    public function history(User $actor, mixed $outcome = null, mixed $from = null, mixed $through = null): LengthAwarePaginator
    {
        $data = Validator::make(['outcome' => $outcome, 'from' => $from, 'through' => $through], [
            'outcome' => ['nullable', Rule::in(['correct', 'incorrect', 'selected_incorrect', 'unknown', 'blank', 'invalid'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'through' => ['nullable', 'date_format:Y-m-d', ...($from === null ? [] : ['after_or_equal:from'])],
        ])->validate();

        $attempts = $this->ownedAttempts($actor);
        if (isset($data['outcome'])) {
            match ($data['outcome']) {
                'unknown' => $attempts->where('attempts.kind', 'unknown')->where('attempts.outcome', 'incorrect'),
                'selected_incorrect' => $attempts->where('attempts.kind', 'selected')->where('attempts.outcome', 'incorrect'),
                default => $attempts->where('attempts.outcome', $data['outcome']),
            };
        }
        if (isset($data['from'])) {
            $attempts->where('attempts.effective_at', '>=', CarbonImmutable::parse($data['from'], $actor->timezone)->utc());
        }
        if (isset($data['through'])) {
            $attempts->where('attempts.effective_at', '<', CarbonImmutable::parse($data['through'], $actor->timezone)->addDay()->utc());
        }

        $query = (clone $attempts)->join('session_items', 'session_items.id', '=', 'attempts.session_item_id')
            ->join('study_sessions', 'study_sessions.id', '=', 'session_items.session_id')
            ->join('question_revisions', 'question_revisions.id', '=', 'attempts.revision_id')
            ->join('questions', 'questions.id', '=', 'attempts.question_id')
            ->select('attempts.public_id', 'attempts.kind', 'attempts.outcome', 'attempts.effective_at',
                'question_revisions.revision_no', 'study_sessions.mode', 'questions.public_id as question_id')
            ->selectRaw(<<<'SQL'
                CASE WHEN question_revisions.access = 'readable' AND questions.visibility = 'active'
                    AND (cast(? as boolean) OR question_revisions.license_code <> 'pending')
                    THEN question_revisions.stem_md END AS prompt
                SQL, [QuestionRevision::allowsLocalContent()])
            ->selectRaw("question_revisions.validity = 'annulled' as annulled")
            ->selectRaw(self::PRACTICE_AVAILABLE, [QuestionRevision::allowsLocalContent()]);

        return $query->orderByDesc('attempts.effective_at')->orderByDesc('attempts.id')->paginate(20, total: fn () => $attempts->count())
            ->appends(array_filter($data, fn ($value) => $value !== null));
    }

    /** @return LengthAwarePaginator<int, stdClass> */
    public function bookmarks(User $actor): LengthAwarePaginator
    {
        abort_unless($actor->hasVerifiedEmail() && $actor->isActive(), 403);

        return DB::table('bookmarks')->join('questions', 'questions.id', '=', 'bookmarks.question_id')
            ->leftJoin('question_revisions', 'question_revisions.id', '=', 'questions.current_revision_id')
            ->where('bookmarks.user_id', $actor->id)
            ->select('questions.public_id as question_id', 'bookmarks.created_at')
            ->selectRaw(<<<'SQL'
                CASE WHEN questions.visibility = 'active' AND question_revisions.access = 'readable'
                    AND question_revisions.validity = 'valid' AND question_revisions.status = 'published'
                    AND (cast(? as boolean) OR question_revisions.license_code <> 'pending')
                    THEN question_revisions.stem_md END AS prompt
                SQL, [QuestionRevision::allowsLocalContent()])
            ->orderByDesc('bookmarks.created_at')->orderByDesc('bookmarks.question_id')->paginate(20);
    }

    public function bookmark(User $actor, Question $question, bool $add): void
    {
        DB::transaction(function () use ($actor, $question, $add): void {
            $owner = $this->lock($actor);
            $key = ['user_id' => $owner->id, 'question_id' => $question->id];

            if (! $add) {
                DB::table('bookmarks')->where($key)->delete();

                return;
            }

            Question::query()->whereKey($question->id)->lock('FOR SHARE')->firstOrFail();
            abort_unless(QuestionRevision::query()->eligible()->where('question_id', $question->id)->exists(), 404);
            DB::table('bookmarks')->insertOrIgnore($key + ['created_at' => now()]);
        }, 3);
    }

    /** @return LengthAwarePaginator<int, stdClass> */
    public function errors(User $actor): LengthAwarePaginator
    {
        $counts = $this->currentAttempts($actor)
            ->selectRaw(<<<'SQL'
                questions.id as question_id, questions.learning_generation,
                count(*) FILTER (WHERE attempts.outcome = 'incorrect') AS error_count,
                max(attempts.id) FILTER (WHERE attempts.outcome = 'incorrect') AS last_error_id,
                max(attempts.id) FILTER (WHERE attempts.outcome = 'correct') AS last_correct_id
                SQL)
            ->groupBy('questions.id', 'questions.learning_generation')
            ->havingRaw("count(*) FILTER (WHERE attempts.outcome = 'incorrect') > 0");
        $manual = DB::table('error_actions')->where('user_id', $actor->id)
            ->selectRaw('question_id, learning_generation, max(after_attempt_id) as last_resolved')
            ->groupBy('question_id', 'learning_generation');

        return DB::query()->fromSub($counts, 'counts')->join('questions', 'questions.id', '=', 'counts.question_id')
            ->join('attempts as latest_error', 'latest_error.id', '=', 'counts.last_error_id')
            ->join('question_revisions', 'question_revisions.id', '=', 'latest_error.revision_id')
            ->leftJoinSub($manual, 'manual', fn ($join) => $join->on('manual.question_id', '=', 'counts.question_id')
                ->on('manual.learning_generation', '=', 'counts.learning_generation'))
            ->select('questions.public_id as question_id', 'counts.error_count', 'latest_error.effective_at', 'question_revisions.stem_md as prompt')
            ->selectRaw(self::PRACTICE_AVAILABLE, [QuestionRevision::allowsLocalContent()])
            ->selectRaw(<<<'SQL'
                CASE WHEN greatest(coalesce(counts.last_correct_id, 0), coalesce(manual.last_resolved, 0)) >= counts.last_error_id
                    THEN 'resolved' ELSE 'open' END AS status
                SQL)
            ->orderByDesc('latest_error.effective_at')->orderByDesc('latest_error.id')->paginate(20);
    }

    public function resolveError(User $actor, Question $question): void
    {
        DB::transaction(function () use ($actor, $question): void {
            $owner = $this->lock($actor);
            $locked = Question::query()->whereKey($question->id)->lock('FOR SHARE')->firstOrFail();
            $last = $this->currentAttempts($owner)->where('questions.id', $question->id)
                ->where('attempts.outcome', 'incorrect')->max('attempts.id');
            abort_unless(is_numeric($last), 404);

            DB::table('error_actions')->insertOrIgnore([
                'user_id' => $owner->id, 'question_id' => $locked->id, 'learning_generation' => $locked->learning_generation,
                'after_attempt_id' => $last, 'effective_at' => now(),
            ]);
        }, 3);
    }

    private function lock(User $actor): User
    {
        $owner = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
        abort_unless($owner->hasVerifiedEmail() && $owner->isActive(), 403);

        return $owner;
    }

    private function currentAttempts(User $actor): Builder
    {
        return $this->attempts($actor)->where('questions.visibility', 'active')
            ->where('question_revisions.access', 'readable')->where('question_revisions.validity', 'valid')
            ->when(! QuestionRevision::allowsLocalContent(), fn (Builder $query) => $query->where('question_revisions.license_code', '<>', 'pending'))
            ->whereColumn('attempts.learning_generation', 'questions.learning_generation');
    }

    private function attempts(User $actor): Builder
    {
        return $this->ownedAttempts($actor)
            ->join('question_revisions', 'question_revisions.id', '=', 'attempts.revision_id')
            ->join('questions', 'questions.id', '=', 'attempts.question_id');
    }

    private function ownedAttempts(User $actor): Builder
    {
        abort_unless($actor->hasVerifiedEmail() && $actor->isActive(), 403);

        return DB::table('attempts')->where('attempts.user_id', $actor->id);
    }
}
