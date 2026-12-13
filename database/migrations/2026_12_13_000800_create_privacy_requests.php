<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('privacy_key')->default(DB::raw('gen_random_uuid()'))->unique();
            $table->enum('account_status', ['active', 'deletion_pending', 'deleted'])->default('active');
        });

        Schema::create('data_exports', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['pending', 'ready', 'revoked'])->default('pending');
            $table->timestampTz('expires_at')->index();
            $table->timestampTz('created_at');
            $table->index(['user_id', 'status']);
        });

        Schema::create('privacy_erasures', function (Blueprint $table): void {
            $table->uuid('privacy_key')->primary();
            $table->timestampTz('requested_at');
            $table->timestampTz('finished_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::drop('privacy_erasures');
        Schema::drop('data_exports');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['privacy_key', 'account_status']);
        });
    }
};
