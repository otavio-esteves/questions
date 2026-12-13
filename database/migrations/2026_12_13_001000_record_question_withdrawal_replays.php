<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_withdrawal_replays', function (Blueprint $table): void {
            $table->foreignId('question_id')->primary()->constrained()->restrictOnDelete();
            $table->timestampTz('withdrawn_at');
            $table->timestampTz('reapplied_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_withdrawal_replays');
    }
};
