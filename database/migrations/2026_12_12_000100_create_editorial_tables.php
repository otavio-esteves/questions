<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('editorial_identity')->nullable();
        });

        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100);
            $table->string('label');
            $table->enum('kind', ['area', 'discipline', 'topic']);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('parent_kind')->nullable();
            $table->unique(['id', 'kind']);
            $table->foreign(['parent_id', 'parent_kind'])->references(['id', 'kind'])->on('subjects');
        });

        DB::statement('ALTER TABLE subjects ADD UNIQUE NULLS NOT DISTINCT (parent_id, slug)');
        DB::statement(<<<'SQL'
            ALTER TABLE subjects ADD CONSTRAINT subjects_hierarchy CHECK (
                (kind = 'area' AND parent_id IS NULL AND parent_kind IS NULL)
                OR (kind = 'discipline' AND parent_id IS NOT NULL AND parent_kind IS NOT DISTINCT FROM 'area')
                OR (kind = 'topic' AND parent_id IS NOT NULL AND parent_kind IS NOT DISTINCT FROM 'discipline')
            )
            SQL);

        Schema::create('learning_objectives', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('label');
            $table->unsignedBigInteger('topic_id')->index();
            $table->string('topic_kind')->default('topic');
            $table->foreign(['topic_id', 'topic_kind'])->references(['id', 'kind'])->on('subjects');
        });

        DB::statement("ALTER TABLE learning_objectives ADD CHECK (topic_kind = 'topic')");

        Schema::create('questions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->unsignedBigInteger('current_revision_id')->nullable();
            $table->enum('visibility', ['active', 'withdrawn'])->default('active');
            $table->unsignedInteger('learning_generation')->default(0);
            $table->unsignedInteger('content_state_version')->default(0);
            $table->timestampsTz();
        });

        Schema::create('question_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_id')->constrained();
            $table->unsignedInteger('revision_no');
            $table->foreignId('author_id')->constrained('users');
            $table->uuid('author_identity');
            $table->foreignId('learning_objective_id')->constrained();
            $table->jsonb('taxonomy_snapshot');
            $table->enum('type', ['single_choice', 'true_false'])->default('single_choice');
            $table->string('locale', 8)->default('pt-BR');
            $table->text('stem_md');
            $table->text('explanation_md');
            $table->enum('difficulty', ['easy', 'medium', 'hard']);
            $table->enum('origin', ['original', 'adapted', 'official_exam'])->default('original');
            $table->string('reference_title');
            $table->text('reference_locator');
            $table->string('license_code', 40);
            $table->text('rights_evidence')->nullable();
            $table->string('attribution')->nullable();
            $table->enum('status', ['draft', 'in_review', 'approved', 'published', 'rejected'])->default('draft');
            $table->enum('validity', ['valid', 'annulled'])->default('valid');
            $table->enum('access', ['readable', 'restricted'])->default('readable');
            $table->enum('change_kind', ['initial', 'editorial', 'substantive'])->default('initial');
            $table->unsignedInteger('learning_generation')->default(0);
            $table->unsignedInteger('draft_version')->default(1);
            $table->string('hash_algorithm', 40)->default('questions-editorial-v1');
            $table->char('content_hash', 64);
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();
            $table->unique(['question_id', 'revision_no']);
            $table->unique(['question_id', 'id']);
            $table->index(['author_id', 'status']);
            $table->index(['status', 'id']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE question_revisions ADD CHECK (
                revision_no > 0 AND draft_version > 0
                AND (status = 'published') = (published_at IS NOT NULL)
                AND (status <> 'published' OR learning_generation > 0)
            )
            SQL);

        Schema::table('questions', function (Blueprint $table): void {
            $table->foreign(['id', 'current_revision_id'])->references(['question_id', 'id'])->on('question_revisions');
        });

        Schema::create('options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('revision_id')->constrained('question_revisions')->cascadeOnDelete();
            $table->uuid('public_id')->unique();
            $table->unsignedSmallInteger('position');
            $table->text('text_md');
            $table->boolean('is_correct');
            $table->text('explanation_md');
            $table->boolean('truth_value')->nullable();
            $table->unique(['revision_id', 'position']);
            $table->unique(['revision_id', 'id']);
            $table->unique(['revision_id', 'truth_value']);
        });

        DB::statement('ALTER TABLE options ADD CHECK (position BETWEEN 1 AND 6)');
        DB::statement('CREATE UNIQUE INDEX options_one_correct ON options (revision_id) WHERE is_correct');

        Schema::create('revision_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('revision_id')->constrained('question_revisions');
            $table->foreignId('reviewer_id')->constrained('users');
            $table->uuid('reviewer_identity');
            $table->char('reviewed_hash', 64);
            $table->enum('verdict', ['approved', 'rejected']);
            $table->text('reason')->nullable();
            $table->jsonb('checklist');
            $table->timestampTz('created_at');
            $table->index(['revision_id', 'id']);
        });

        Schema::create('revision_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('revision_id')->constrained('question_revisions');
            $table->foreignId('actor_id')->constrained('users');
            $table->string('kind', 32);
            $table->char('content_hash', 64);
            $table->timestampTz('created_at');
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION guard_published_revision() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF OLD.status = 'published' THEN
                    IF TG_OP = 'DELETE' THEN
                        RAISE EXCEPTION 'Published revisions cannot be deleted' USING ERRCODE = '23514';
                    END IF;
                    IF (to_jsonb(NEW) - ARRAY['validity','access','updated_at'])
                        IS DISTINCT FROM (to_jsonb(OLD) - ARRAY['validity','access','updated_at']) THEN
                        RAISE EXCEPTION 'Published content is immutable' USING ERRCODE = '23514';
                    END IF;
                END IF;
                IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER published_revision_guard BEFORE UPDATE OR DELETE ON question_revisions
                FOR EACH ROW EXECUTE FUNCTION guard_published_revision();

            CREATE OR REPLACE FUNCTION guard_published_options() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                question_revision bigint;
            BEGIN
                IF TG_OP = 'UPDATE' AND NEW.revision_id <> OLD.revision_id THEN
                    RAISE EXCEPTION 'Options cannot move across revisions' USING ERRCODE = '23514';
                END IF;
                IF TG_OP = 'INSERT' THEN question_revision := NEW.revision_id;
                ELSE question_revision := OLD.revision_id;
                END IF;
                IF (SELECT status FROM question_revisions WHERE id = question_revision FOR UPDATE) = 'published' THEN
                    RAISE EXCEPTION 'Published options are immutable' USING ERRCODE = '23514';
                END IF;
                IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER published_options_guard BEFORE INSERT OR UPDATE OR DELETE ON options
                FOR EACH ROW EXECUTE FUNCTION guard_published_options();
            SQL);
    }

    public function down(): void
    {
        Schema::drop('revision_events');
        Schema::drop('revision_reviews');
        Schema::drop('options');
        Schema::table('questions', function (Blueprint $table): void {
            $table->dropForeign(['id', 'current_revision_id']);
        });
        Schema::drop('question_revisions');
        Schema::drop('questions');
        Schema::drop('learning_objectives');
        Schema::drop('subjects');
        DB::unprepared('DROP FUNCTION guard_published_options(); DROP FUNCTION guard_published_revision();');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('editorial_identity');
        });
    }
};
