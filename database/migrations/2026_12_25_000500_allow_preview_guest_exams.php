<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->updateOwnership("mode <> 'review' OR user_id IS NOT NULL");
    }

    public function down(): void
    {
        $this->updateOwnership("mode <> 'exam' OR user_id IS NOT NULL");
    }

    private function updateOwnership(string $ownership): void
    {
        DB::statement(<<<SQL
            ALTER TABLE study_sessions DROP CONSTRAINT study_sessions_check,
            ADD CONSTRAINT study_sessions_check CHECK (
                (user_id IS NULL) <> (guest_actor_id IS NULL)
                AND ({$ownership})
                AND item_count BETWEEN 1 AND CASE
                    WHEN mode <> 'exam' THEN 50
                    WHEN filters->>'exam' = 'INSS 2022 · Técnico do Seguro Social' THEN 112
                    ELSE 90 END
                AND cursor BETWEEN 1 AND item_count
            )
            SQL);
    }
};
