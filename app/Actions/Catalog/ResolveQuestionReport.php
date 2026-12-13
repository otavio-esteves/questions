<?php

namespace App\Actions\Catalog;

use App\Models\QuestionReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

final class ResolveQuestionReport
{
    public function handle(User $actor, QuestionReport $report, mixed $resolution): void
    {
        Gate::forUser($actor)->authorize('viewAny', QuestionReport::class);
        $data = Validator::make(['resolution' => $resolution], [
            'resolution' => ['required', 'string', 'max:2000', 'regex:/\\S/u', 'not_regex:/\\x00/'],
        ])->validate();

        DB::transaction(function () use ($actor, $report, $data): void {
            $currentActor = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($currentActor)->authorize('viewAny', QuestionReport::class);
            $locked = QuestionReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'open', 409);

            $locked->forceFill([
                'status' => 'resolved', 'resolved_by' => $currentActor->id,
                'resolution' => $data['resolution'], 'resolved_at' => now(),
            ])->save();
        }, 3);
    }
}
