<?php

namespace App\Actions\Editorial;

use App\Actions\Privacy\RecoveryLedger;
use App\Editorial\EditorialMedia;
use App\Editorial\EditorialRevision;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

final class RestrictEditorialMedia
{
    public function __construct(private readonly RecoveryLedger $ledger) {}

    public function handle(User $actor, string $id, mixed $reason): void
    {
        Gate::forUser($actor)->authorize('import', QuestionRevision::class);
        $reason = Validator::make(['reason' => $reason], [
            'reason' => ['required', 'string', 'max:3000', 'regex:/\S/u', 'not_regex:/\x00/'],
        ])->validate()['reason'];

        DB::transaction(function () use ($actor, $id, $reason): void {
            $actor = EditorialRevision::lockActor($actor);
            Gate::forUser($actor)->authorize('import', QuestionRevision::class);
            $this->withdraw($id, $actor, $reason);
        }, 3);
    }

    public function reapply(string $id, CarbonImmutable $withdrawnAt): void
    {
        DB::transaction(fn () => $this->withdraw($id, withdrawnAt: $withdrawnAt), 3);
    }

    private function withdraw(string $id, ?User $actor = null, ?string $reason = null, ?CarbonImmutable $withdrawnAt = null): void
    {
        EditorialMedia::serializePublication();
        $dependencies = QuestionRevision::query()->where('status', 'published')->where('validity', 'valid')
            ->whereJsonContains('media_bindings->prompt', $id);
        $questionIds = (clone $dependencies)->distinct()->pluck('question_id')->all();
        Question::query()->whereKey($questionIds)->orderBy('id')->lockForUpdate()->get(['id']);
        $revisions = $dependencies->orderBy('id')->lockForUpdate()->get();

        if (DB::table('media_assets')->where('public_id', $id)->lockForUpdate()->first(['public_id']) === null) {
            abort_if($actor !== null, 404);

            return;
        }

        $time = CarbonImmutable::parse((string) DB::scalar('select clock_timestamp()'));
        $inserted = DB::table('media_withdrawals')->insertOrIgnore([
            'asset_id' => $id, 'actor_id' => $actor?->id, 'reason' => $reason,
            'withdrawn_at' => $withdrawnAt ?? $time, 'reapplied_at' => $actor === null ? $time : null,
        ]);
        if ($actor !== null && $inserted > 0) {
            $this->ledger->record('media', $id, $time);
        }

        if ($revisions->isNotEmpty()) {
            QuestionRevision::query()->whereKey($revisions->modelKeys())->update(['validity' => 'annulled']);
            Question::query()->whereKey($revisions->pluck('question_id')->unique()->all())->increment('content_state_version');
            if ($actor !== null) {
                foreach ($revisions as $revision) {
                    EditorialRevision::event($revision, $actor, 'annulled', __('Imagem do enunciado retirada.'));
                }
            }
        }
    }
}
