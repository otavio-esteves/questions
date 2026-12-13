<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("create index questions_active_revision_idx on questions (current_revision_id) where visibility = 'active'");
        foreach (['area', 'discipline', 'topic'] as $level) {
            DB::statement("create index question_revisions_catalog_{$level}_idx on question_revisions
                ((taxonomy_snapshot->'{$level}'->>'key'), id desc)
                where status = 'published' and validity = 'valid' and access = 'readable'");
        }
    }

    public function down(): void
    {
        foreach (['area', 'discipline', 'topic'] as $level) {
            DB::statement("drop index question_revisions_catalog_{$level}_idx");
        }
        DB::statement('drop index questions_active_revision_idx');
    }
};
