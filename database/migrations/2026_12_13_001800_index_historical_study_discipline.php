<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("alter table question_revisions add column discipline_label text generated always as (taxonomy_snapshot->'discipline'->>'label') stored");
        DB::statement("create index question_revisions_study_discipline on question_revisions (id) include (discipline_label) where validity = 'valid' and access = 'readable'");
        // As colunas geradas ainda não foram calculadas no registro NEW de um trigger BEFORE.
        DB::unprepared(<<<'SQL'
            create or replace function guard_published_revision() returns trigger language plpgsql as $$
            begin
                if old.status = 'published' then
                    if tg_op = 'DELETE' then
                        raise exception 'Published revisions cannot be deleted' using errcode = '23514';
                    end if;
                    if (to_jsonb(new) - array['validity','access','updated_at','discipline_label'])
                        is distinct from (to_jsonb(old) - array['validity','access','updated_at','discipline_label']) then
                        raise exception 'Published content is immutable' using errcode = '23514';
                    end if;
                end if;
                if tg_op = 'DELETE' then return old; end if;
                return new;
            end;
            $$;
            SQL);
    }

    public function down(): void
    {
        // O guard anterior produz a mesma comparação quando a chave derivada está ausente.
        DB::statement('drop index question_revisions_study_discipline');
        DB::statement('alter table question_revisions drop column discipline_label');
    }
};
