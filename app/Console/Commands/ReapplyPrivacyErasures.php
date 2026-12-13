<?php

namespace App\Console\Commands;

use App\Actions\Privacy\AccountPrivacy;
use App\Actions\Privacy\RecoveryLedger;
use App\Actions\Privacy\ReportPrivacy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ReapplyPrivacyErasures extends Command
{
    protected $signature = 'questions:reapply-erasures {--force : Confirma a execução no banco restaurado isolado}';

    protected $description = 'Reaplica o registro privado de eliminações após restaurar um backup';

    public function handle(AccountPrivacy $privacy, RecoveryLedger $ledger, ReportPrivacy $reports): int
    {
        if ($this->option('force') !== true) {
            return self::FAILURE;
        }

        foreach ($ledger->records('erasure') as $key => $requestedAt) {
            DB::table('privacy_erasures')->insertOrIgnore(['privacy_key' => $key, 'requested_at' => $requestedAt]);
            $privacy->erase($key);
        }
        $reports->reapplyRedactions();

        return self::SUCCESS;
    }
}
