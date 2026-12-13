<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_sessions', function (Blueprint $table): void {
            $table->timestampTz('started_at', 6)->change();
            $table->timestampTz('expires_at', 6)->nullable()->change();
            $table->timestampTz('finalized_at', 6)->nullable()->change();
        });

        Schema::table('session_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('selected_option_id')->nullable();
            $table->boolean('marked')->default(false);
            $table->unsignedInteger('version')->default(0);
            $table->timestampTz('saved_at', 6)->nullable();
            $table->foreign(['revision_id', 'selected_option_id'])->references(['revision_id', 'id'])->on('options');
        });

        Schema::create('exam_results', function (Blueprint $table): void {
            $table->foreignId('session_id')->primary()->constrained('study_sessions')->cascadeOnDelete();
            $table->unsignedSmallInteger('total');
            $table->unsignedSmallInteger('correct');
            $table->unsignedSmallInteger('incorrect');
            $table->unsignedSmallInteger('blank');
            $table->unsignedSmallInteger('invalid');
            $table->timestampTz('finalized_at', 6);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE exam_results ADD CHECK (
                total BETWEEN 1 AND 50 AND total = correct + incorrect + blank + invalid
                AND least(correct, incorrect, blank, invalid) >= 0
            )
            SQL);
    }

    public function down(): void
    {
        Schema::drop('exam_results');
        Schema::table('session_items', function (Blueprint $table): void {
            $table->dropForeign(['revision_id', 'selected_option_id']);
            $table->dropColumn(['selected_option_id', 'marked', 'version', 'saved_at']);
        });
    }
};
