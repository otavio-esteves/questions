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
            $table->enum('role', ['student', 'author', 'reviewer', 'admin'])->default('student');
            $table->string('locale', 16)->default('pt_BR');
            $table->string('timezone', 64)->default('America/Sao_Paulo');
        });

        DB::statement('ALTER TABLE users ADD CONSTRAINT users_email_lowercase CHECK (email = lower(email))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_email_lowercase');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role', 'locale', 'timezone']);
        });
    }
};
