<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_sessions', function (Blueprint $table): void {
            $table->unsignedSmallInteger('repeated_item_count')->default(0);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE study_sessions ADD CONSTRAINT study_sessions_repeated_item_count_check
            CHECK (repeated_item_count BETWEEN 0 AND item_count AND (mode = 'practice' OR repeated_item_count = 0))
            SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE study_sessions DROP CONSTRAINT study_sessions_repeated_item_count_check');
        Schema::table('study_sessions', function (Blueprint $table): void {
            $table->dropColumn('repeated_item_count');
        });
    }
};
