<?php

namespace App\Actions\Study;

use App\Models\QuestionRevision;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use stdClass;

final class StudyPerformance
{
    /** @return array{from:string, through:string, first:list<stdClass>, overall:list<stdClass>} */
    public function handle(User $user, mixed $from, mixed $through): array
    {
        abort_unless($user->hasVerifiedEmail() && $user->isActive(), 403);
        $today = now()->setTimezone($user->timezone)->startOfDay();
        $period = Validator::make([
            'from' => $from ?? $today->subDays(29)->toDateString(),
            'through' => $through ?? $today->toDateString(),
        ], ['from' => ['required', 'date_format:Y-m-d'], 'through' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']])->validate();
        $start = CarbonImmutable::parse($period['from'], $user->timezone)->utc();
        $end = CarbonImmutable::parse($period['through'], $user->timezone)->addDay()->utc();

        $ranked = DB::table('attempts')
            ->join('question_revisions', 'question_revisions.id', '=', 'attempts.revision_id')
            ->join('questions', 'questions.id', '=', 'attempts.question_id')
            ->where('attempts.user_id', $user->id)->where('attempts.effective_at', '<', $end)
            ->where('questions.visibility', 'active')->where('question_revisions.validity', 'valid')->where('question_revisions.access', 'readable')
            ->when(! QuestionRevision::allowsLocalContent(), fn ($query) => $query->where('question_revisions.license_code', '<>', 'pending'))
            ->whereIn('attempts.outcome', ['correct', 'incorrect', 'blank'])
            ->select('attempts.question_id', 'attempts.outcome', 'attempts.kind', 'attempts.effective_at', 'question_revisions.discipline_label as subject')
            ->selectRaw("row_number() over (partition by attempts.question_id, (attempts.kind = 'blank') order by attempts.effective_at, attempts.id) as first_position");
        $grouped = DB::query()->fromSub($ranked, 'eligible')->where('effective_at', '>=', $start)->where('effective_at', '<', $end)
            ->selectRaw(<<<'SQL'
                subject, count(*) filter (where kind <> 'blank') as total,
                count(distinct question_id) filter (where kind <> 'blank') as questions,
                count(*) filter (where outcome = 'correct') as correct,
                count(*) filter (where kind = 'unknown') as unknown,
                count(*) filter (where kind = 'blank') as blank,
                count(*) filter (where first_position = 1 and kind <> 'blank') as first_total,
                count(*) filter (where first_position = 1 and kind = 'unknown') as first_unknown,
                count(*) filter (where first_position = 1 and outcome = 'correct') as first_correct
                SQL)
            ->groupBy('subject');
        $prioritized = DB::query()->fromSub($grouped, 'grouped')->selectRaw(<<<'SQL'
            grouped.*,
            row_number() over (order by questions desc, subject) as overall_rank,
            row_number() over (order by first_total desc, subject) as first_rank
            SQL);
        $rows = DB::query()->fromSub($prioritized, 'prioritized')->where('overall_rank', '<=', 50)
            ->orWhere(fn ($query) => $query->where('first_rank', '<=', 50)->where('first_total', '>', 0))->get();

        return [
            'from' => $period['from'], 'through' => $period['through'],
            'first' => array_values($rows->filter(fn (stdClass $row): bool => $row->first_rank <= 50 && $row->first_total > 0)
                ->sortBy('first_rank')->map(fn (stdClass $row): stdClass => (object) [
                    'subject' => $row->subject, 'total' => $row->first_total, 'questions' => $row->first_total, 'correct' => $row->first_correct,
                    'unknown' => $row->first_unknown, 'blank' => null,
                ])->all()),
            'overall' => array_values($rows->filter(fn (stdClass $row): bool => $row->overall_rank <= 50)
                ->sortBy('overall_rank')->map(fn (stdClass $row): stdClass => (object) [
                    'subject' => $row->subject, 'total' => $row->total, 'questions' => $row->questions, 'correct' => $row->correct,
                    'unknown' => $row->unknown, 'blank' => $row->blank,
                ])->all()),
        ];
    }
}
