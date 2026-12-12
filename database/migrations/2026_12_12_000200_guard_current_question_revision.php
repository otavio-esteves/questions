<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION guard_current_question_revision() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.current_revision_id IS NOT NULL AND NOT EXISTS (
                    SELECT 1 FROM question_revisions
                    WHERE question_id = NEW.id AND id = NEW.current_revision_id AND status = 'published'
                ) THEN
                    RAISE EXCEPTION 'The current revision must be published for this question' USING ERRCODE = '23514';
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER current_question_revision_guard
                BEFORE INSERT OR UPDATE OF current_revision_id ON questions
                FOR EACH ROW EXECUTE FUNCTION guard_current_question_revision();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER current_question_revision_guard ON questions;
            DROP FUNCTION guard_current_question_revision();
            SQL);
    }
};
