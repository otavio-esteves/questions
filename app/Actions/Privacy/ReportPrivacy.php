<?php

namespace App\Actions\Privacy;

use App\Models\QuestionReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ReportPrivacy
{
    public function __construct(private readonly RecoveryLedger $ledger) {}

    public function detach(User $owner, CarbonImmutable $requestedAt): void
    {
        $deadline = $requestedAt->utc()->addDays(30);
        DB::table('question_reports')->where('reporter_id', $owner->id)->update([
            'reporter_id' => null, 'description_expires_at' => $deadline,
            ...($deadline->lte(now()) ? ['description' => ''] : []),
        ]);
    }

    public function redact(User $actor, QuestionReport $report): void
    {
        DB::transaction(function () use ($actor, $report): void {
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('viewAny', QuestionReport::class);
            $locked = QuestionReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();
            if ($locked->description === '') {
                return;
            }

            $locked->forceFill(['description' => ''])->save();
            $this->ledger->record('report', $locked->privacy_id, now());
        }, 3);
    }

    public function reapplyRedactions(): void
    {
        foreach ($this->ledger->records('report') as $id => $removedAt) {
            DB::transaction(function () use ($id, $removedAt): void {
                DB::table('question_reports')->where('privacy_id', $id)->update(['description' => '']);
                $this->ledger->record('report', $id, CarbonImmutable::parse($removedAt));
            }, 3);
        }
    }

    public function purgeExpired(): void
    {
        $expired = DB::table('question_reports')->where('description_expires_at', '<=', now())->where('description', '<>', '');
        $ids = (clone $expired)->orderBy('description_expires_at')->orderBy('id')->limit(500)->pluck('id');
        $expired->whereIn('id', $ids)->update(['description' => '']);
    }
}
