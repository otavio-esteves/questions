<?php

namespace App\Actions\Editorial;

use App\Editorial\EditorialMarkdown;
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
        DB::transaction(fn () => $this->publish($actor, $candidate, $expectedHash, direct: false, local: false), 3);
    }

    public function direct(User $actor, QuestionRevision $candidate, string $expectedHash, bool $local = false): void
    {
        DB::transaction(fn () => $this->publish($actor, $candidate, $expectedHash, direct: true, local: $local), 3);
    }

    /** @param list<QuestionRevision> $revisions */
    public function publishImport(User $actor, array $revisions, bool $local): void
    {
        // A importação já tem uma transação por lote. Evita um savepoint por questão.
        abort_unless(DB::transactionLevel() > 0, 409);
        foreach ($revisions as $revision) {
            $this->publish($actor, $revision, $revision->content_hash, direct: true, local: $local);
        }
    }

    private function publish(User $actor, QuestionRevision $candidate, string $expectedHash, bool $direct, bool $local): void
    {
        abort_if($local && ! QuestionRevision::allowsLocalContent(), 403);
        $actor = EditorialRevision::lockActor($actor);
        EditorialMedia::serializePublication();
        $revision = EditorialRevision::lock($candidate);
        $this->authorize($actor, $revision, $local);

        $question = $revision->question;
        abort_unless($question !== null && hash_equals($revision->content_hash, $expectedHash), 409,
            __('O conteúdo mudou. Reabra a prévia antes de publicar.'));

        if ($revision->status === 'published' && $question->current_revision_id === $revision->id) {
            abort_if(! $local && $revision->license_code === 'pending', 409);

            return;
        }

        $previous = $question->current_revision_id === null ? null
            : $question->revisions()->whereKey($question->current_revision_id)->firstOrFail();
        $direct = $direct && $this->allowsDirectPublication($revision);
        $this->assertPublishable($revision, $previous, $direct, $local);
        $generation = $question->learning_generation + (int) ($revision->change_kind !== 'editorial');

        DB::table('revision_prompts')->insert([
            'revision_id' => $revision->id,
            'prompt' => app(EditorialMarkdown::class)->promptText($revision->stem_md),
        ]);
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

        $reason = match (true) {
            $local && $revision->license_code === 'pending' => 'Ativação direta para uso local. Direitos pendentes.',
            $direct && app()->environment('preview') => 'Inclusão direta na prévia por autorização do mantenedor.',
            $direct => 'Publicação direta por operador autorizado.',
            default => null,
        };
        EditorialRevision::event($revision, $actor, 'published', $reason);
        if ($previous !== null) {
            EditorialRevision::event($previous, $actor, 'superseded');
        }
    }

    public function validateImportPublication(User $actor, QuestionRevision $revision, ?QuestionRevision $previous, bool $local): void
    {
        $this->authorize($actor, $revision, $local);
        $this->assertPublishable($revision, $previous, $this->allowsDirectPublication($revision), $local);
    }

    private function allowsDirectPublication(QuestionRevision $revision): bool
    {
        if (app()->environment(['local', 'testing'])) {
            return true;
        }

        return app()->environment('preview') && app()->runningInConsole()
            && config('questions.preview_papers') && $revision->origin === 'official_exam'
            && $revision->license_code === 'permission-specific'
            && $revision->rights_evidence === config('questions.preview_authorization');
    }

    private function authorize(User $actor, QuestionRevision $revision, bool $local): void
    {
        $gate = Gate::forUser($actor);
        if (! $local || ! $gate->allows('update', $revision)) {
            $gate->authorize('publish', $revision);
        }
    }

    private function assertPublishable(QuestionRevision $revision, ?QuestionRevision $previous, bool $direct, bool $local): void
    {
        $hash = EditorialRevision::hash($revision);
        abort_unless(hash_equals($revision->content_hash, $hash), 409);
        if ($direct) {
            abort_unless(in_array($revision->status, ['draft', 'in_review', 'approved'], true), 409);
        } else {
            $this->assertApproved($revision, $hash);
        }

        EditorialRevision::assertReviewable($revision);
        if ($local && $revision->license_code === 'pending') {
            abort_unless($revision->origin === 'official_exam' && filled($revision->attribution), 409);
            EditorialRevision::assertMediaAvailable($revision);
        } else {
            EditorialRevision::assertRights($revision);
        }

        EditorialRevision::assertRevisionChange($revision, $previous);
        abort_unless($revision->validity === 'valid' && $revision->access === 'readable', 409);
    }

    private function assertApproved(QuestionRevision $revision, string $hash): void
    {
        $message = __('A publicação exige a aprovação independente desta versão.');
        abort_unless($revision->status === 'approved' && $revision->exists, 409, $message);
        $review = DB::table('revision_reviews')->where('revision_id', $revision->id)->latest('id')->first();
        abort_unless($review !== null
            && $review->verdict === 'approved'
            && $review->reviewer_id !== $revision->author_id
            && $review->reviewer_identity !== $revision->author_identity
            && hash_equals($review->reviewed_hash, $hash), 409,
            $message);
    }
}
