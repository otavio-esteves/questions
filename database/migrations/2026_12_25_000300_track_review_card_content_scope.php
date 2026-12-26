<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('review_cards', function (Blueprint $table): void {
            $table->boolean('local_content')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('review_cards', fn (Blueprint $table) => $table->dropColumn('local_content'));
    }
};
