<?php

namespace App\Actions\Editorial;

use App\Editorial\EditorialMedia;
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
            EditorialMedia::serializePublication();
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

            $previous = $question->current_revision_id === null ? null
                : $question->revisions()->whereKey($question->current_revision_id)->firstOrFail();
            EditorialRevision::assertRevisionChange($revision, $previous);
            abort_unless($revision->validity === 'valid' && $revision->access === 'readable', 409);
            $generation = $question->learning_generation + (int) ($revision->change_kind !== 'editorial');

            $revision->forceFill([
                'status' => 'published',
                'learning_generation' => $generation,
                'published_at' => now(),
            ])->save();
            $question->forceFill([
                'current_revision_id' => $revision->id,
                'learning_generation' => $generation,
                'content_state_version' => $question->content_state_version + 1,
            ])->save();

            EditorialRevision::event($revision, $actor, 'published');
            if ($previous !== null) {
                EditorialRevision::event($previous, $actor, 'superseded');
            }
        }, 3);
    }
}
