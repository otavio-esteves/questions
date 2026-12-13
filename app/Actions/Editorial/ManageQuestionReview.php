<?php

namespace App\Actions\Editorial;

use App\Editorial\EditorialRevision;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ManageQuestionReview
{
    public const CHECKLIST = [
        'independent' => 'Revisei como pessoa distinta da autoria e resolvi a questão de forma independente.',
        'educational' => 'Confirmei objetivo, gabarito único e explicações de todas as alternativas.',
        'references' => 'Conferi as fontes, a apresentação do conteúdo e possíveis duplicatas.',
        'rights' => 'Verifiquei a evidência dos direitos e a atribuição, sem dados pessoais indevidos.',
    ];

    public function submit(User $actor, QuestionRevision $candidate, int $version): void
    {
        DB::transaction(function () use ($actor, $candidate, $version): void {
            $actor = EditorialRevision::lockActor($actor);
            $revision = EditorialRevision::lock($candidate);
            Gate::forUser($actor)->authorize('update', $revision);

            abort_unless($revision->status === 'draft' && $revision->draft_version === $version, 409,
                __('O rascunho mudou. Reabra a revisão e tente novamente.'));

            EditorialRevision::assertReviewable($revision);
            $revision->forceFill([
                'status' => 'in_review',
                'content_hash' => EditorialRevision::hash($revision),
            ])->save();

            EditorialRevision::event($revision, $actor, 'submitted');
        }, 3);
    }

    /** @param array<string, mixed> $input */
    public function decide(User $actor, QuestionRevision $candidate, array $input): void
    {
        Gate::forUser($actor)->authorize('review', $candidate);

        $rules = [
            'verdict' => ['required', Rule::in(['approved', 'rejected'])],
            'reviewed_hash' => ['required', 'string', 'size:64'],
            'reason' => ['required_if:verdict,rejected', 'nullable', 'string', 'max:3000'],
        ];

        foreach (array_keys(self::CHECKLIST) as $criterion) {
            $rules["checklist.$criterion"] = ['exclude_unless:verdict,approved', 'accepted'];
        }

        $data = Validator::make($input, $rules)->validate();

        DB::transaction(function () use ($actor, $candidate, $data): void {
            $actor = EditorialRevision::lockActor($actor);
            $revision = EditorialRevision::lock($candidate);
            Gate::forUser($actor)->authorize('review', $revision);

            abort_unless($revision->status === 'in_review'
                && hash_equals($revision->content_hash, $data['reviewed_hash'])
                && hash_equals($revision->content_hash, EditorialRevision::hash($revision)), 409,
                __('O conteúdo mudou. Reabra a prévia antes de revisar.'));

            $approved = $data['verdict'] === 'approved';

            if ($approved) {
                EditorialRevision::assertReviewable($revision);
                EditorialRevision::assertRights($revision);
                $question = $revision->question;
                $previous = $question->current_revision_id === null ? null
                    : $question->revisions()->whereKey($question->current_revision_id)->firstOrFail();
                EditorialRevision::assertRevisionChange($revision, $previous);
            }

            DB::table('revision_reviews')->insert([
                'revision_id' => $revision->id,
                'reviewer_id' => $actor->id,
                'reviewer_identity' => $actor->editorial_identity,
                'reviewed_hash' => $revision->content_hash,
                'verdict' => $data['verdict'],
                'reason' => $data['reason'] ?? null,
                'checklist' => json_encode($approved ? array_fill_keys(array_keys(self::CHECKLIST), true) : new \stdClass, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            $revision->forceFill(['status' => $data['verdict']])->save();
            EditorialRevision::event($revision, $actor, $data['verdict']);
        }, 3);
    }
}
