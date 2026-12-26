<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->limits("CASE WHEN filters->>'exam' = 'INSS 2022 · Técnico do Seguro Social' THEN 112 ELSE 90 END", 112);
    }

    public function down(): void
    {
        $this->limits('90', 90);
    }

    private function limits(string $examLimit, int $resultLimit): void
    {
        DB::statement(<<<SQL
            ALTER TABLE study_sessions DROP CONSTRAINT study_sessions_check,
            ADD CONSTRAINT study_sessions_check CHECK (
                (user_id IS NULL) <> (guest_actor_id IS NULL)
                AND (mode <> 'exam' OR user_id IS NOT NULL)
                AND item_count BETWEEN 1 AND CASE WHEN mode = 'exam' THEN {$examLimit} ELSE 50 END
                AND cursor BETWEEN 1 AND item_count
            )
            SQL);
        DB::statement(<<<SQL
            ALTER TABLE exam_results DROP CONSTRAINT exam_results_check,
            ADD CONSTRAINT exam_results_check CHECK (
                total BETWEEN 1 AND {$resultLimit} AND total = correct + incorrect + blank + invalid
                AND least(correct, incorrect, blank, invalid) >= 0
            )
            SQL);
    }
};
