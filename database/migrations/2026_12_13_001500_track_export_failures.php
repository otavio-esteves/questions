<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('alter table data_exports drop constraint data_exports_status_check');
        DB::statement("alter table data_exports add constraint data_exports_status_check check (status in ('pending', 'ready', 'revoked', 'failed'))");
        DB::statement("create index data_exports_pending on data_exports (created_at, id) where status = 'pending'");
    }

    public function down(): void
    {
        DB::statement('drop index data_exports_pending');
        DB::table('data_exports')->where('status', 'failed')->update(['status' => 'revoked']);
        DB::statement('alter table data_exports drop constraint data_exports_status_check');
        DB::statement("alter table data_exports add constraint data_exports_status_check check (status in ('pending', 'ready', 'revoked'))");
    }
};
