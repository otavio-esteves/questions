<?php

namespace App\Actions\Editorial;

use App\Editorial\EditorialRevision;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PublishQuestionRevision
{
    public function handle(User $actor, QuestionRevision $candidate, string $expectedHash): void
    {
        DB::transaction(function () use ($actor, $candidate, $expectedHash): void {
            $actor = EditorialRevision::lockActor($actor);
            $revision = EditorialRevision::lock($candidate);
            Gate::forUser($actor)->authorize('publish', $revision);

            $question = $revision->question;
            abort_unless($question !== null && hash_equals($revision->content_hash, $expectedHash), 409,
                __('O conteúdo mudou. Reabra a prévia antes de publicar.'));

            if ($revision->status === 'published' && $question->current_revision_id === $revision->id) {
                return;
            }

            $review = DB::table('revision_reviews')->where('revision_id', $revision->id)->latest('id')->first();
            $hash = EditorialRevision::hash($revision);

            abort_unless($revision->status === 'approved'
                && $review !== null
                && $review->verdict === 'approved'
                && $review->reviewer_id !== $revision->author_id
                && $review->reviewer_identity !== $revision->author_identity
                && hash_equals($revision->content_hash, $hash)
                && hash_equals($review->reviewed_hash, $hash), 409,
                __('A publicação exige a aprovação independente desta versão.'));

            EditorialRevision::assertReviewable($revision);
            EditorialRevision::assertRights($revision);

            abort_unless($question->current_revision_id === null && $revision->revision_no === 1
                && $revision->validity === 'valid' && $revision->access === 'readable', 409,
                __('Somente a primeira revisão válida pode ser publicada nesta etapa.'));

            $revision->forceFill([
                'status' => 'published',
                'learning_generation' => 1,
                'published_at' => now(),
            ])->save();
            $question->forceFill([
                'current_revision_id' => $revision->id,
                'learning_generation' => 1,
                'content_state_version' => 1,
            ])->save();

            EditorialRevision::event($revision, $actor, 'published');
        }, 3);
    }
}
