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
            $table->timestampTz('cleanup_retry_at')->nullable();
        });
        DB::statement('create index data_exports_cleanup_due on data_exports (coalesce(cleanup_retry_at, expires_at), id)');
    }

    public function down(): void
    {
        DB::statement('drop index data_exports_cleanup_due');
        Schema::table('data_exports', function (Blueprint $table): void {
            $table->dropColumn('cleanup_retry_at');
        });
    }
};
