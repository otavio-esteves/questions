<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_actors', function (Blueprint $table): void {
            $table->id();
            $table->char('secret_hash', 64)->unique();
            $table->timestampTz('expires_at')->index();
        });

        Schema::create('study_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('guest_actor_id')->nullable()->constrained()->cascadeOnDelete();
            $table->enum('mode', ['practice', 'exam', 'review']);
            $table->enum('status', ['active', 'finalized', 'expired', 'abandoned'])->default('active');
            $table->unsignedSmallInteger('cursor')->default(1);
            $table->unsignedSmallInteger('item_count');
            $table->jsonb('filters');
            $table->timestampTz('started_at');
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('finalized_at')->nullable();
            $table->index(['user_id', 'status']);
            $table->index(['guest_actor_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE study_sessions ADD CHECK (
                (user_id IS NULL) <> (guest_actor_id IS NULL)
                AND (mode <> 'exam' OR user_id IS NOT NULL)
                AND item_count BETWEEN 1 AND 50 AND cursor BETWEEN 1 AND item_count
            )
            SQL);

        Schema::create('session_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id')->constrained('study_sessions')->cascadeOnDelete();
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('revision_id');
            $table->unsignedSmallInteger('position');
            $table->enum('state', ['pending', 'answered', 'skipped', 'unavailable', 'finalized'])->default('pending');
            $table->unique(['session_id', 'position']);
            $table->unique(['session_id', 'question_id']);
            $table->unique(['id', 'question_id', 'revision_id']);
            $table->foreign(['question_id', 'revision_id'])->references(['question_id', 'id'])->on('question_revisions');
        });

        Schema::create('attempts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('session_item_id')->unique();
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('revision_id');
            $table->unsignedBigInteger('option_id')->nullable();
            $table->enum('kind', ['selected', 'unknown', 'blank']);
            $table->enum('outcome', ['correct', 'incorrect', 'blank', 'invalid']);
            $table->unsignedInteger('learning_generation');
            $table->unsignedInteger('current_generation_at_accept');
            $table->timestampTz('effective_at', 6);
            $table->foreign(['session_item_id', 'question_id', 'revision_id'])
                ->references(['id', 'question_id', 'revision_id'])->on('session_items')->cascadeOnDelete();
            $table->foreign(['revision_id', 'option_id'])->references(['revision_id', 'id'])->on('options');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE attempts ADD CHECK (
                (kind = 'selected' AND option_id IS NOT NULL AND outcome IN ('correct','incorrect','invalid'))
                OR (kind = 'unknown' AND option_id IS NULL AND outcome IN ('incorrect','invalid'))
                OR (kind = 'blank' AND option_id IS NULL AND outcome IN ('blank','invalid'))
            )
            SQL);

        Schema::create('study_intentions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id')->constrained('study_sessions')->cascadeOnDelete();
            $table->string('owner_key', 40);
            $table->string('operation', 32);
            $table->uuid('request_id');
            $table->char('payload_hash', 64);
            $table->string('result_kind', 32);
            $table->timestampTz('created_at');
            $table->unique(['owner_key', 'operation', 'request_id']);
        });
    }

    public function down(): void
    {
        Schema::drop('study_intentions');
        Schema::drop('attempts');
        Schema::drop('session_items');
        Schema::drop('study_sessions');
        Schema::drop('guest_actors');
    }
};
