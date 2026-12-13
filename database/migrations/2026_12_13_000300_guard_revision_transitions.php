<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revision_events', function (Blueprint $table): void {
            $table->string('reason', 3000)->nullable();
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION guard_current_question_revision() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                target_no integer;
                current_no integer;
            BEGIN
                IF NEW.current_revision_id IS NOT NULL THEN
                    SELECT revision_no INTO target_no FROM question_revisions
                    WHERE question_id = NEW.id AND id = NEW.current_revision_id AND status = 'published';
                    IF target_no IS NULL THEN
                        RAISE EXCEPTION 'The current revision must be published for this question' USING ERRCODE = '23514';
                    END IF;
                END IF;

                IF TG_OP = 'UPDATE' AND OLD.current_revision_id IS NOT NULL
                    AND NEW.current_revision_id IS DISTINCT FROM OLD.current_revision_id THEN
                    SELECT revision_no INTO current_no FROM question_revisions WHERE id = OLD.current_revision_id;
                    IF target_no IS NULL OR target_no <= current_no THEN
                        RAISE EXCEPTION 'The current revision cannot move backwards' USING ERRCODE = '23514';
                    END IF;
                END IF;

                RETURN NEW;
            END;
            $$;

            CREATE OR REPLACE FUNCTION guard_revision_event() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Editorial events are append-only' USING ERRCODE = '23514';
            END;
            $$;

            CREATE TRIGGER revision_event_guard BEFORE UPDATE OR DELETE ON revision_events
                FOR EACH ROW EXECUTE FUNCTION guard_revision_event();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER revision_event_guard ON revision_events;
            DROP FUNCTION guard_revision_event();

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
            SQL);

        Schema::table('revision_events', function (Blueprint $table): void {
            $table->dropColumn('reason');
        });
    }
};
