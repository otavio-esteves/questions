<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class RevokeRestoredAccess extends Command
{
    protected $signature = 'questions:revoke-restored-access {--force : Confirma a execução no banco restaurado isolado}';

    protected $description = 'Revoga sessões, exportações e credenciais temporárias recuperadas de um backup';

    public function handle(): int
    {
        if ($this->option('force') !== true) {
            return self::FAILURE;
        }

        DB::transaction(function (): void {
            DB::table('sessions')->delete();
            DB::table('password_reset_tokens')->delete();
            DB::table('users')->whereNotNull('remember_token')->update(['remember_token' => null]);
            DB::table('data_exports')->update(['status' => 'revoked', 'expires_at' => now()]);
        }, 3);

        return self::SUCCESS;
    }
}
