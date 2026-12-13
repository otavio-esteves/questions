<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            alter table question_reports add column privacy_id uuid, add column description_expires_at timestamptz;
            update question_reports set privacy_id = md5(concat('questions:report:', id, ':', revision_id, ':', extract(epoch from created_at)))::uuid;
            alter table question_reports alter column privacy_id set default gen_random_uuid(), alter column privacy_id set not null;
            alter table question_reports add constraint question_reports_privacy_id_unique unique (privacy_id);
            create index question_reports_description_expiry on question_reports (description_expires_at, id)
                where description_expires_at is not null and description <> '';
            create index question_reports_reporter on question_reports (reporter_id) where reporter_id is not null;
            alter table recovery_ledger drop constraint recovery_ledger_kind_check;
            alter table recovery_ledger add check (kind in ('erasure', 'question', 'media', 'report'));
            SQL);
    }

    public function down(): void
    {
        if (DB::table('question_reports')->whereNotNull('description_expires_at')->exists()
            || DB::table('recovery_ledger')->where('kind', 'report')->exists()) {
            throw new LogicException('O retorno de versão deve conservar os prazos e os registros de remoção de denúncias.');
        }

        DB::unprepared(<<<'SQL'
            alter table recovery_ledger drop constraint recovery_ledger_kind_check;
            alter table recovery_ledger add check (kind in ('erasure', 'question', 'media'));
            drop index question_reports_reporter;
            alter table question_reports drop column description_expires_at, drop column privacy_id;
            SQL);
    }
};
