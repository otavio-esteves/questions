<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained();
            $table->timestampTz('created_at');
            $table->primary(['user_id', 'question_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('error_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained();
            $table->unsignedInteger('learning_generation');
            $table->foreignId('after_attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->timestampTz('effective_at', 6);
            $table->unique(['user_id', 'question_id', 'learning_generation', 'after_attempt_id']);
        });
    }

    public function down(): void
    {
        Schema::drop('error_actions');
        Schema::drop('bookmarks');
    }
};
