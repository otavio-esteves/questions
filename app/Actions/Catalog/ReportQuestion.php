<?php

namespace App\Actions\Catalog;

use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class ReportQuestion
{
    /**
     * @param  array<string, mixed>  $input
     * @param  int|null  $authorizedRevision  Revision number from an authorized study projection.
     */
    public function handle(Question $question, ?User $actor, array $input, ?int $authorizedRevision = null): void
    {
        $validated = Validator::make($input, [
            'revision' => ['required', 'integer', 'between:1,2147483647'],
            'category' => ['required', Rule::in(QuestionReport::CATEGORIES)],
            'description' => ['required', 'string', 'max:2000', 'regex:/\\S/u', 'not_regex:/\\x00/'],
        ])->validate();

        DB::transaction(function () use ($question, $actor, $validated, $authorizedRevision): void {
            $reporter = $actor === null ? null : User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_if($reporter !== null && ! $reporter->isActive(), 403);
            $locked = Question::query()->whereKey($question->id)->lockForUpdate()->firstOrFail();
            $revisions = QuestionRevision::query()->where('question_id', $locked->id);
            if ($authorizedRevision === null) {
                $revisions->eligible();
            } else {
                abort_unless($locked->visibility === 'active', 404);
                $revisions->where('revision_no', $authorizedRevision)
                    ->where('status', 'published')->where('validity', 'valid')->where('access', 'readable');
            }
            $revision = $revisions->lockForUpdate()->firstOrFail();
            abort_unless($revision->revision_no === (int) $validated['revision'], 409);

            (new QuestionReport)->forceFill([
                'revision_id' => $revision->id,
                'reporter_id' => $reporter?->id,
                'category' => $validated['category'],
                'description' => $validated['description'],
            ])->save();
        }, 3);
    }
}
