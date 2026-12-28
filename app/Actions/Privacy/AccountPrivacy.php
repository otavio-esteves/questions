<?php

namespace App\Actions\Privacy;

use App\Jobs\ExportStudyData;
use App\Jobs\PurgeStudyAccount;
use App\Models\DataExport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class AccountPrivacy
{
    public function __construct(private readonly RecoveryLedger $ledger, private readonly ReportPrivacy $reports) {}

    public function requestExport(User $actor): void
    {
        DB::transaction(function () use ($actor): void {
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->isActive() && $user->hasVerifiedEmail(), 403);
            $existing = DataExport::query()->where('user_id', $user->id)->where('expires_at', '>', now())
                ->where(fn ($query) => $query->where('status', 'pending')->orWhere(
                    fn ($ready) => $ready->where('status', 'ready')->where('format_version', DataExport::FORMAT_VERSION),
                ))->exists();
            if ($existing) {
                return;
            }

            $export = new DataExport;
            $export->forceFill([
                'public_id' => (string) Str::uuid(), 'user_id' => $user->id,
                'status' => 'pending', 'created_at' => now(), 'expires_at' => now()->addHours(24),
                'format_version' => DataExport::FORMAT_VERSION,
            ])->save();
            ExportStudyData::dispatch($export->id)->afterCommit();
        }, 3);
    }

    public function requestErasure(User $actor): void
    {
        DB::transaction(function () use ($actor): void {
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->canSignIn() && ($user->hasVerifiedEmail() || config('questions.preview_papers')), 403);
            $time = now();
            DB::table('privacy_erasures')->insertOrIgnore(['privacy_key' => $user->privacy_key, 'requested_at' => $time]);
            $user->forceFill([
                'account_status' => 'deletion_pending', 'remember_token' => null,
                'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
            ])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DataExport::query()->where('user_id', $user->id)->update(['status' => 'revoked']);
            $this->reports->detach($user, $time);
            $this->ledger->record('erasure', $user->privacy_key, $time);
            PurgeStudyAccount::dispatch($user->privacy_key)->afterCommit();
        }, 3);
    }

    public function erase(string $key): void
    {
        $entry = DB::table('privacy_erasures')->where('privacy_key', $key)->first();
        if ($entry === null || $entry->finished_at !== null) {
            return;
        }

        DB::transaction(function () use ($key): void {
            $user = User::query()->where('privacy_key', $key)->lockForUpdate()->first();
            $entry = DB::table('privacy_erasures')->where('privacy_key', $key)->lockForUpdate()->first();
            if ($entry === null || $entry->finished_at !== null) {
                return;
            }

            if ($user !== null) {
                foreach (DataExport::query()->where('user_id', $user->id)->cursor() as $export) {
                    if (! Storage::disk('privacy')->delete($export->file())) {
                        throw new RuntimeException('Não foi possível invalidar um arquivo de exportação.');
                    }
                }
                DataExport::query()->where('user_id', $user->id)->delete();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                DB::table('study_sessions')->where('user_id', $user->id)->delete();
                DB::table('review_cards')->where('user_id', $user->id)->delete();
                DB::table('review_actions')->where('user_id', $user->id)->delete();
                DB::table('bookmarks')->where('user_id', $user->id)->delete();
                $this->reports->detach($user, CarbonImmutable::parse($entry->requested_at));

                if ($this->retainsEditorialIdentity($user)) {
                    $user->forceFill([
                        'account_status' => 'deleted', 'name' => __('Conta excluída'),
                        'email' => $key.'@deleted.invalid', 'email_verified_at' => null,
                        'password' => Hash::make(Str::random(64)), 'remember_token' => null,
                        'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
                        'locale' => 'pt_BR', 'timezone' => 'America/Sao_Paulo', 'review_sequence' => 0,
                    ])->save();
                } else {
                    $user->delete();
                }
            }

            DB::table('privacy_erasures')->where('privacy_key', $key)->update(['finished_at' => now(), 'retry_at' => null]);
        }, 3);
    }

    private function retainsEditorialIdentity(User $user): bool
    {
        foreach ([
            ['question_revisions', 'author_id'], ['revision_reviews', 'reviewer_id'],
            ['revision_events', 'actor_id'], ['question_reports', 'resolved_by'], ['import_records', 'actor_id'], ['media_withdrawals', 'actor_id'],
        ] as [$table, $field]) {
            if (DB::table($table)->where($field, $user->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
