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

    private function limit(int $items): void
    {
        DB::statement(<<<SQL
            ALTER TABLE exam_results DROP CONSTRAINT exam_results_check,
            ADD CONSTRAINT exam_results_check CHECK (
                total BETWEEN 1 AND {$items} AND total = correct + incorrect + blank + invalid
                AND least(correct, incorrect, blank, invalid) >= 0
            )
            SQL);
    }
};
