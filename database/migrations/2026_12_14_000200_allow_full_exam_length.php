<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->limit(90);
    }

    public function down(): void
    {
        $this->limit(50);
    }

    private function limit(int $exam): void
    {
        DB::statement(<<<SQL
            ALTER TABLE study_sessions DROP CONSTRAINT study_sessions_check,
            ADD CONSTRAINT study_sessions_check CHECK (
                (user_id IS NULL) <> (guest_actor_id IS NULL)
                AND (mode <> 'exam' OR user_id IS NOT NULL)
                AND item_count BETWEEN 1 AND CASE WHEN mode = 'exam' THEN {$exam} ELSE 50 END
                AND cursor BETWEEN 1 AND item_count
            )
            SQL);
    }
};
