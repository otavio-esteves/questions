<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('privacy_erasures', function (Blueprint $table): void {
            $table->timestampTz('retry_at', 6)->nullable();
        });
        Schema::table('study_sessions', function (Blueprint $table): void {
            $table->timestampTz('expiry_retry_at', 6)->nullable();
        });

        DB::statement('create index privacy_erasures_retry_due on privacy_erasures
            (coalesce(retry_at, requested_at), privacy_key) where finished_at is null');
        DB::statement("create index study_sessions_expiry_retry_due on study_sessions
            (coalesce(expiry_retry_at, expires_at), id) where mode = 'exam' and status = 'active' and expires_at is not null");
    }

    public function down(): void
    {
        DB::statement('drop index study_sessions_expiry_retry_due');
        DB::statement('drop index privacy_erasures_retry_due');
        Schema::table('study_sessions', function (Blueprint $table): void {
            $table->dropColumn('expiry_retry_at');
        });
        Schema::table('privacy_erasures', function (Blueprint $table): void {
            $table->dropColumn('retry_at');
        });
    }
};
