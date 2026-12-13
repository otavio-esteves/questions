<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', fn (Blueprint $table) => $table->foreignId('user_id')->nullable());

        DB::unprepared(<<<'SQL'
            update attempts set user_id = study_sessions.user_id
            from session_items join study_sessions on study_sessions.id = session_items.session_id
            where session_items.id = attempts.session_item_id and study_sessions.user_id is not null;

            create index attempts_owner_history on attempts (user_id, effective_at desc, id desc)
                where user_id is not null;

            create or replace function derive_attempt_owner() returns trigger language plpgsql as $$
            begin
                select study_sessions.user_id into new.user_id
                from session_items join study_sessions on study_sessions.id = session_items.session_id
                where session_items.id = new.session_item_id;
                return new;
            end;
            $$;
            create trigger attempt_owner before insert or update of session_item_id, user_id on attempts
                for each row execute function derive_attempt_owner();

            create or replace function guard_pinned_study_owner() returns trigger language plpgsql as $$
            begin
                raise exception 'The owner of a study session or item is immutable' using errcode = '23514';
            end;
            $$;
            create trigger study_session_owner_guard before update of user_id, guest_actor_id on study_sessions
                for each row when (old.user_id is distinct from new.user_id or old.guest_actor_id is distinct from new.guest_actor_id)
                execute function guard_pinned_study_owner();
            create trigger session_item_owner_guard before update of session_id on session_items
                for each row when (old.session_id is distinct from new.session_id)
                execute function guard_pinned_study_owner();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            drop trigger session_item_owner_guard on session_items;
            drop trigger study_session_owner_guard on study_sessions;
            drop function guard_pinned_study_owner();
            drop trigger attempt_owner on attempts;
            drop function derive_attempt_owner();
            drop index attempts_owner_history;
            SQL);
        Schema::table('attempts', fn (Blueprint $table) => $table->dropColumn('user_id'));
    }
};
