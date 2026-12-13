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
    /** @param array<string, mixed> $input */
    public function handle(Question $question, ?User $actor, array $input): void
    {
        $validated = Validator::make($input, [
            'revision' => ['required', 'integer', 'between:1,2147483647'],
            'category' => ['required', Rule::in(QuestionReport::CATEGORIES)],
            'description' => ['required', 'string', 'max:2000', 'regex:/\\S/u', 'not_regex:/\\x00/'],
        ])->validate();

        DB::transaction(function () use ($question, $actor, $validated): void {
            $reporter = $actor === null ? null : User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_if($reporter !== null && ! $reporter->isActive(), 403);
            $locked = Question::query()->whereKey($question->id)->lockForUpdate()->firstOrFail();
            $revision = QuestionRevision::query()->eligible()->where('question_id', $locked->id)->lockForUpdate()->firstOrFail();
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
