<?php

namespace App\Console\Commands;

use App\Actions\Privacy\RecoveryLedger;
use Illuminate\Console\Command;

final class SyncRecoveryLedger extends Command
{
    protected $signature = 'questions:sync-recovery-ledger {--drain : Sincroniza todos os registros pendentes}';

    protected $description = 'Copia para o armazenamento separado os registros de recuperação confirmados no PostgreSQL';

    public function handle(RecoveryLedger $ledger): int
    {
        $failures = $ledger->sync($this->option('drain') === true);
        if ($failures > 0) {
            $this->error("Registros de recuperação pendentes neste processamento: $failures.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
