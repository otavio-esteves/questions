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
        DB::table('privacy_erasures')->whereNull('finished_at')->orderBy('requested_at')->limit(100)->pluck('privacy_key')
            ->each(fn (string $key) => PurgeStudyAccount::dispatch($key));

        $expiresAt = now();
        DataExport::query()->where('status', 'pending')->where('created_at', '<=', $expiresAt->subMinutes(15))
            ->where('expires_at', '>', $expiresAt)->orderBy('created_at')->orderBy('id')->limit(100)->pluck('id')
            ->each(fn (int $id) => ExportStudyData::dispatch($id));

        $failures = 0;
        foreach (DataExport::query()->where('expires_at', '<=', $expiresAt)->orderBy('id')->limit(100)->get() as $export) {
            try {
                DB::transaction(function () use ($export, $expiresAt): void {
                    User::query()->whereKey($export->user_id)->lockForUpdate()->first();
                    $expired = DataExport::query()->whereKey($export->id)->where('expires_at', '<=', $expiresAt)->lockForUpdate()->first();
                    if ($expired === null) {
                        return;
                    }

                    if (! Storage::disk('privacy')->delete($expired->file())) {
                        throw new RuntimeException('Não foi possível limpar uma exportação expirada.');
                    }

                    $expired->delete();
                }, 3);
            } catch (Throwable $error) {
                $failures++;
                Log::error('Falha na limpeza de uma exportação expirada.', ['export_id' => $export->id, 'exception_type' => $error::class]);
            }
        }

        $guests = GuestActor::query()->where('expires_at', '<=', $expiresAt)->orderBy('id')->limit(500)->pluck('id');
        GuestActor::query()->whereKey($guests->all())->where('expires_at', '<=', $expiresAt)->delete();

        if ($failures > 0) {
            $this->error("Falhas na limpeza de exportações neste lote: $failures.");
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
