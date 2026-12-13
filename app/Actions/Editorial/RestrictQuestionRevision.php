<?php

namespace App\Actions\Editorial;

use App\Actions\Privacy\RecoveryLedger;
use App\Editorial\EditorialRevision;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

final class RestrictQuestionRevision
{
    public function __construct(private readonly RecoveryLedger $ledger) {}

    public function handle(User $actor, QuestionRevision $candidate, mixed $reason, bool $withdraw): void
    {
        Gate::forUser($actor)->authorize('restrict', $candidate);
        $data = Validator::make(['reason' => $reason], [
            'reason' => ['required', 'string', 'max:3000', 'regex:/\\S/u', 'not_regex:/\\x00/'],
        ])->validate();

        DB::transaction(function () use ($actor, $candidate, $data, $withdraw): void {
            $actor = EditorialRevision::lockActor($actor);
            $revision = EditorialRevision::lock($candidate);
            Gate::forUser($actor)->authorize('restrict', $revision);
            $question = $revision->question;

            if ($withdraw) {
                if ($question->visibility === 'withdrawn') {
                    return;
                }
                $question->visibility = 'withdrawn';
            } else {
                if ($revision->validity === 'annulled') {
                    return;
                }
                $revision->forceFill(['validity' => 'annulled'])->save();
            }

            $question->content_state_version++;
            $question->save();
            EditorialRevision::event($revision, $actor, $withdraw ? 'withdrawn' : 'annulled', $data['reason']);
            if ($withdraw) {
                $this->ledger->record('question', $question->public_id, now());
            }
        }, 3);
    }
}
