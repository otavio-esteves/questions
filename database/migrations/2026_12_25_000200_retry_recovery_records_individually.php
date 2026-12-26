<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recovery_ledger', function (Blueprint $table): void {
            $table->timestampTz('retry_at', 6)->nullable();
        });
        DB::statement('create index recovery_ledger_due on recovery_ledger
            (coalesce(retry_at, decided_at), kind, subject_id) where mirrored_at is null');
    }

    public function down(): void
    {
        DB::statement('drop index recovery_ledger_due');
        Schema::table('recovery_ledger', fn (Blueprint $table) => $table->dropColumn('retry_at'));
    }
};
