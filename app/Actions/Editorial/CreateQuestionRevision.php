<?php

namespace App\Actions\Editorial;

use App\Editorial\EditorialRevision;
use App\Models\Option;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class CreateQuestionRevision
{
    public function handle(User $actor, QuestionRevision $candidate): QuestionRevision
    {
        return DB::transaction(function () use ($actor, $candidate): QuestionRevision {
            $actor = EditorialRevision::lockActor($actor);
            $source = EditorialRevision::lock($candidate);
            Gate::forUser($actor)->authorize('revise', $source);
            $question = $source->question;
            abort_unless($question->current_revision_id === $source->id, 409);

            $latest = $question->revisions()->max('revision_no');
            abort_unless(is_int($latest) && $latest < 2147483647, 409);
            $draft = $source->replicate(['discipline_label']);
            $draft->forceFill([
                'revision_no' => $latest + 1,
                'author_id' => $actor->id,
                'author_identity' => $actor->editorial_identity,
                'status' => 'draft',
                'draft_version' => 1,
                'change_kind' => 'substantive',
                'learning_generation' => 0,
                'published_at' => null,
                'access' => 'readable',
                'validity' => 'valid',
                'content_hash' => str_repeat('0', 64),
            ])->save();
            $draft->setRelation('question', $question);

            foreach ($source->options()->get() as $option) {
                $copy = new Option;
                $copy->forceFill([
                    'revision_id' => $draft->id,
                    'public_id' => (string) Str::uuid(),
                    'position' => $option->position,
                    'text_md' => $option->text_md,
                    'explanation_md' => $option->explanation_md,
                    'is_correct' => $option->is_correct,
                    'truth_value' => $option->truth_value,
                ])->save();
            }

            $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
            EditorialRevision::event($draft, $actor, 'draft_created');

            return $draft;
        }, 3);
    }
}
