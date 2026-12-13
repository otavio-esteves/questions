<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->uuid('public_id')->primary();
            $table->uuid('owner_identity');
            $table->binary('body');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->char('sha256', 64);
            $table->string('license_code', 40);
            $table->text('rights_evidence');
            $table->string('attribution', 1000);
            $table->timestampTz('created_at');
        });
        Schema::table('question_revisions', function (Blueprint $table): void {
            $table->jsonb('media_bindings')->default('[]');
        });
        DB::statement('alter table media_assets add check (octet_length(body) between 1 and 5242880 and width between 1 and 4096 and height between 1 and 4096 and width * height <= 8000000)');
        DB::statement('create trigger media_asset_immutable before update or delete on media_assets for each row execute function guard_revision_event()');
    }

    public function down(): void
    {
        Schema::table('question_revisions', fn (Blueprint $table) => $table->dropColumn('media_bindings'));
        Schema::dropIfExists('media_assets');
    }
};
