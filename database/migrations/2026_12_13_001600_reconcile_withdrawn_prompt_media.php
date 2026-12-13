<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("create index question_revisions_prompt_media on question_revisions using gin ((media_bindings->'prompt')) where status = 'published' and validity = 'valid'");
        DB::statement(<<<'SQL'
            with annulled as (
                update question_revisions set validity = 'annulled'
                where status = 'published' and validity = 'valid' and exists (
                    select 1 from media_withdrawals where (media_bindings->'prompt') @> to_jsonb(media_withdrawals.asset_id)
                )
                returning question_id
            )
            update questions set content_state_version = content_state_version + 1
            where id in (select question_id from annulled)
            SQL);
    }

    public function down(): void
    {
        DB::statement('drop index question_revisions_prompt_media');
    }
};
