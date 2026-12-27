<?php

use App\Editorial\EditorialMarkdown;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revision_prompts', function (Blueprint $table): void {
            $table->foreignId('revision_id')->primary()->constrained('question_revisions')->cascadeOnDelete();
            $table->text('prompt');
        });

        $markdown = app(EditorialMarkdown::class);
        DB::table('question_revisions')->where('status', 'published')->select('id', 'stem_md')
            ->chunkById(100, function ($rows) use ($markdown): void {
                DB::table('revision_prompts')->insert($rows->map(fn ($row) => [
                    'revision_id' => $row->id, 'prompt' => $markdown->promptText($row->stem_md),
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('revision_prompts');
    }
};
