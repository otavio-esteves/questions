<?php

namespace App\Console\Commands;

use App\Actions\Privacy\ReportPrivacy;
use App\Jobs\ExportStudyData;
use App\Jobs\PurgeStudyAccount;
use App\Models\DataExport;
use App\Models\GuestActor;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class ResumePrivacyRequests extends Command
{
    protected $signature = 'questions:resume-privacy';

    protected $description = 'Retoma exclusões e limpa exportações e visitantes expirados';

    public function handle(ReportPrivacy $reports): int
    {
        $reports->purgeExpired();
        $erasureFailures = $this->resumeErasures();
        $exportFailures = $this->resumeExports();

        $expiresAt = now();
        $cleanupDue = 'coalesce(cleanup_retry_at, expires_at)';
        $dueExports = DataExport::query()->where('expires_at', '<=', $expiresAt)->whereRaw("$cleanupDue <= ?", [$expiresAt]);
        $failures = 0;
        foreach ((clone $dueExports)->orderByRaw($cleanupDue)->orderBy('id')->limit(100)->get() as $export) {
            try {
                $error = DB::transaction(function () use ($export, $dueExports): ?Throwable {
                    User::query()->whereKey($export->user_id)->lockForUpdate()->first();
                    $expired = (clone $dueExports)->whereKey($export->id)->lockForUpdate()->first();
                    if ($expired === null) {
                        return null;
                    }

                    try {
                        if (! Storage::disk('privacy')->delete($expired->file())) {
                            throw new RuntimeException('Não foi possível limpar uma exportação expirada.');
                        }
                    } catch (Throwable $error) {
                        $expired->forceFill(['cleanup_retry_at' => now()->addHour()])->save();

                        return $error;
                    }

                    $expired->delete();

                    return null;
                }, 3);
            } catch (Throwable $exception) {
                $error = $exception;
            }

            if ($error !== null) {
                $failures++;
                Log::error('Falha na limpeza de uma exportação expirada.', ['export_id' => $export->id, 'exception_type' => $error::class]);
            }
        }

        $guests = GuestActor::query()->where('expires_at', '<=', $expiresAt)->orderBy('id')->limit(500)->pluck('id');
        GuestActor::query()->whereKey($guests->all())->where('expires_at', '<=', $expiresAt)->delete();

        if ($failures > 0) {
            $this->error("Falhas na limpeza de exportações neste lote: $failures.");
        }
        if ($erasureFailures > 0) {
            $this->error("Falhas ao retomar exclusões neste lote: $erasureFailures.");
        }
        if ($exportFailures > 0) {
            $this->error("Falhas ao retomar exportações neste lote: $exportFailures.");
        }

        return $failures + $erasureFailures + $exportFailures === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function resumeExports(): int
    {
        $ids = DB::transaction(function (): array {
            $time = now();
            $due = 'coalesce(dispatch_retry_at, created_at)';
            $ids = DataExport::query()->where('status', 'pending')
                ->where('created_at', '<=', $time->subMinutes(15))->where('expires_at', '>', $time)
                ->whereRaw("$due <= ?", [$time->format('Y-m-d H:i:s.uP')])
                ->orderByRaw($due)->orderBy('id')->limit(100)->lock('FOR UPDATE SKIP LOCKED')
                ->pluck('id')->all();

            DataExport::query()->whereKey($ids)->update(['dispatch_retry_at' => $time->addHour()->format('Y-m-d H:i:s.uP')]);

            return $ids;
        }, 3);

        $failures = 0;
        foreach ($ids as $id) {
            try {
                ExportStudyData::dispatch($id);
            } catch (Throwable $error) {
                $failures++;
                Log::error('Falha ao retomar uma exportação.', ['export_id' => $id, 'exception_type' => $error::class]);
            }
        }

        return $failures;
    }

    private function resumeErasures(): int
    {
        $keys = DB::transaction(function (): array {
            $time = now();
            $due = 'coalesce(retry_at, requested_at)';
            $keys = DB::table('privacy_erasures')->whereNull('finished_at')->whereRaw("$due <= ?", [$time->format('Y-m-d H:i:s.uP')])
                ->orderByRaw($due)->orderBy('privacy_key')->limit(100)->lock('FOR UPDATE SKIP LOCKED')
                ->pluck('privacy_key')->all();

            DB::table('privacy_erasures')->whereIn('privacy_key', $keys)
                ->update(['retry_at' => $time->addHour()->format('Y-m-d H:i:s.uP')]);

            return $keys;
        }, 3);

        $failures = 0;
        foreach ($keys as $key) {
            try {
                PurgeStudyAccount::dispatch($key);
            } catch (Throwable $error) {
                $failures++;
                Log::error('Falha ao retomar uma exclusão de conta.', ['exception_type' => $error::class]);
            }
        }

        return $failures;
    }
}
