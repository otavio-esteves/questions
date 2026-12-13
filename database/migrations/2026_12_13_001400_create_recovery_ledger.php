<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recovery_ledger', function (Blueprint $table): void {
            $table->enum('kind', ['erasure', 'question', 'media']);
            $table->uuid('subject_id');
            $table->timestampTz('decided_at', 6);
            $table->timestampTz('mirrored_at', 6)->nullable();
            $table->primary(['kind', 'subject_id']);
        });

        DB::statement('create index recovery_ledger_pending on recovery_ledger (decided_at, kind, subject_id) where mirrored_at is null');
        DB::statement(<<<'SQL'
            insert into recovery_ledger (kind, subject_id, decided_at)
            select 'erasure', privacy_key, requested_at from privacy_erasures
            union all
            select 'media', asset_id, withdrawn_at from media_withdrawals
            union all
            select 'question', questions.public_id, min(withdrawals.withdrawn_at)
            from questions join (
                select question_revisions.question_id, revision_events.created_at as withdrawn_at
                from revision_events join question_revisions on question_revisions.id = revision_events.revision_id
                where revision_events.kind = 'withdrawn'
                union all
                select question_id, withdrawn_at from question_withdrawal_replays
            ) withdrawals on withdrawals.question_id = questions.id
            where questions.visibility = 'withdrawn'
            group by questions.public_id
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('recovery_ledger');
    }
};
