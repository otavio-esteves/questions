<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('revision_id')->constrained('question_revisions');
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('category', ['error', 'ambiguity', 'rights', 'other']);
            $table->string('description', 2000);
            $table->enum('status', ['open', 'resolved'])->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->string('resolution', 2000)->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'id']);
            $table->index('revision_id');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE question_reports ADD CHECK (
                (status = 'open' AND resolved_at IS NULL AND resolved_by IS NULL AND resolution IS NULL)
                OR (status = 'resolved' AND resolved_at IS NOT NULL AND resolved_by IS NOT NULL AND resolution IS NOT NULL)
            )
            SQL);
    }

    public function down(): void
    {
        Schema::drop('question_reports');
    }
};
