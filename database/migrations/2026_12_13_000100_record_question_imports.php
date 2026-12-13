<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_revisions', function (Blueprint $table): void {
            $table->string('reference_title', 500)->change();
            $table->string('attribution', 1000)->nullable()->change();
            $table->jsonb('import_metadata')->nullable();
        });

        Schema::create('import_records', function (Blueprint $table): void {
            $table->foreignId('revision_id')->primary()->constrained('question_revisions');
            $table->foreignId('actor_id')->constrained('users');
            $table->string('hash_algorithm', 40);
            $table->char('imported_hash', 64);
            $table->char('editorial_hash', 64);
            $table->unsignedInteger('draft_version');
            $table->char('fingerprint', 64)->index();
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::drop('import_records');
        Schema::table('question_revisions', function (Blueprint $table): void {
            $table->dropColumn('import_metadata');
        });
    }
};
