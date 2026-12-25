<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_exports', function (Blueprint $table): void {
            $table->timestampTz('dispatch_retry_at', 6)->nullable();
        });
        DB::statement("create index data_exports_dispatch_due on data_exports
            (coalesce(dispatch_retry_at, created_at), id) where status = 'pending'");
    }

    public function down(): void
    {
        DB::statement('drop index data_exports_dispatch_due');
        Schema::table('data_exports', function (Blueprint $table): void {
            $table->dropColumn('dispatch_retry_at');
        });
    }
};
