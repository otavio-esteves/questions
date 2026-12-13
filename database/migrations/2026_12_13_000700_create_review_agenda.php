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
            $table->unsignedBigInteger('review_sequence')->default(0);
        });

        Schema::create('review_events', function (Blueprint $table): void {
            $table->foreignId('attempt_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained();
            $table->unsignedBigInteger('sequence');
            $table->string('algorithm_version', 24)->default('simple-v1');
            $table->unique(['user_id', 'sequence']);
            $table->index(['user_id', 'question_id', 'sequence']);
        });

        Schema::create('review_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained();
            $table->unsignedBigInteger('sequence');
            $table->unsignedInteger('generation');
            $table->enum('kind', ['suspend', 'reactivate']);
            $table->timestampTz('effective_at', 6);
            $table->unique(['user_id', 'sequence']);
            $table->index(['user_id', 'question_id', 'sequence']);
        });

        Schema::create('review_cards', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained();
            $table->unsignedInteger('learning_generation');
            $table->unsignedInteger('reconciled_state_version');
            $table->smallInteger('stage')->nullable();
            $table->timestampTz('due_at', 6)->nullable();
            $table->timestampTz('suspended_at', 6)->nullable();
            $table->primary(['user_id', 'question_id']);
            $table->index(['user_id', 'due_at']);
        });

        DB::statement('ALTER TABLE review_cards ADD CHECK (stage BETWEEN 0 AND 5 AND (stage IS NULL) = (due_at IS NULL))');
        DB::statement(<<<'SQL'
            INSERT INTO review_events (attempt_id, user_id, question_id, sequence)
            SELECT attempts.id, study_sessions.user_id, attempts.question_id,
                row_number() OVER (PARTITION BY study_sessions.user_id ORDER BY attempts.effective_at, attempts.id)
            FROM attempts JOIN session_items ON session_items.id = attempts.session_item_id
            JOIN study_sessions ON study_sessions.id = session_items.session_id
            WHERE study_sessions.user_id IS NOT NULL
            SQL);
        DB::statement(<<<'SQL'
            UPDATE users SET review_sequence = ledger.last_sequence FROM (
                SELECT user_id, max(sequence) as last_sequence FROM review_events GROUP BY user_id
            ) AS ledger WHERE users.id = ledger.user_id
            SQL);
    }

    public function down(): void
    {
        Schema::drop('review_cards');
        Schema::drop('review_actions');
        Schema::drop('review_events');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('review_sequence'));
    }
};
