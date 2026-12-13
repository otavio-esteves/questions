<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_withdrawals', function (Blueprint $table): void {
            $table->uuid('asset_id')->primary()->references('public_id')->on('media_assets')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->timestampTz('withdrawn_at');
            $table->timestampTz('reapplied_at')->nullable();
        });
        DB::statement('alter table media_withdrawals add check ((actor_id is not null and reason is not null and reapplied_at is null) or (actor_id is null and reason is null and reapplied_at is not null))');
        DB::statement('create trigger media_withdrawal_immutable before update or delete on media_withdrawals for each row execute function guard_revision_event()');
    }

    public function down(): void
    {
        Schema::dropIfExists('media_withdrawals');
    }
};
