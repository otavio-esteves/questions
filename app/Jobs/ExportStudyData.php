<?php

namespace App\Jobs;

use App\Models\DataExport;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class ExportStudyData implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $exportId) {}

    public function handle(): void
    {
        $request = DataExport::query()->find($this->exportId);
        if ($request === null) {
            return;
        }

        DB::transaction(function () use ($request): void {
            $owner = User::query()->whereKey($request->user_id)->lockForUpdate()->first();
            $export = DataExport::query()->whereKey($request->id)->lockForUpdate()->first();
            if ($owner === null || ! $owner->isActive() || $export === null || $export->status !== 'pending' || $export->expires_at->isPast()) {
                return;
            }

            $stream = tmpfile();
            if ($stream === false) {
                throw new RuntimeException('Arquivo temporário indisponível.');
            }

            try {
                $this->write($stream, $owner);
                rewind($stream);
                if (! Storage::disk('privacy')->put($export->file(), $stream)) {
                    throw new RuntimeException('Exportação privada indisponível.');
                }
                $export->forceFill(['status' => 'ready'])->save();
            } finally {
                fclose($stream);
            }
        }, 3);
    }

    public function failed(): void
    {
        DataExport::query()->whereKey($this->exportId)->where('status', 'pending')->update(['status' => 'failed']);
    }

    /** @param resource $stream */
    private function write($stream, User $owner): void
    {
        $write = static function (string $chunk) use ($stream): void {
            if (fwrite($stream, $chunk) !== strlen($chunk)) {
                throw new RuntimeException('Não foi possível completar a exportação.');
            }
        };
        $write('{"account":'.json_encode($owner->only(['name', 'email', 'locale', 'timezone', 'created_at']), JSON_THROW_ON_ERROR));
        $collections = [
            'attempts' => [DB::table('attempts')->join('session_items', 'session_items.id', '=', 'attempts.session_item_id')
                ->join('study_sessions', 'study_sessions.id', '=', 'session_items.session_id')->where('attempts.user_id', $owner->id)
                ->join('questions', 'questions.id', '=', 'attempts.question_id')
                ->join('question_revisions', 'question_revisions.id', '=', 'attempts.revision_id')
                ->leftJoin('options', 'options.id', '=', 'attempts.option_id')
                ->select('attempts.public_id', 'questions.public_id as question_id', 'question_revisions.revision_no', 'options.public_id as selected_option_id',
                    'attempts.kind', 'attempts.outcome', 'attempts.effective_at', 'study_sessions.mode'), 'attempts.id'],
            'favorites' => [DB::table('bookmarks')->join('questions', 'questions.id', '=', 'bookmarks.question_id')
                ->where('bookmarks.user_id', $owner->id)->select('questions.public_id', 'bookmarks.created_at'), 'bookmarks.question_id'],
            'review_actions' => [DB::table('review_actions')->join('questions', 'questions.id', '=', 'review_actions.question_id')
                ->where('user_id', $owner->id)->select('questions.public_id as question_id', 'kind', 'generation', 'effective_at'), 'review_actions.id'],
            'error_actions' => [DB::table('error_actions')->join('questions', 'questions.id', '=', 'error_actions.question_id')
                ->where('user_id', $owner->id)->select('questions.public_id as question_id', 'error_actions.learning_generation', 'effective_at'), 'error_actions.id'],
            'reports' => [DB::table('question_reports')->join('question_revisions', 'question_revisions.id', '=', 'question_reports.revision_id')
                ->join('questions', 'questions.id', '=', 'question_revisions.question_id')->where('reporter_id', $owner->id)
                ->select('questions.public_id as question_id', 'question_revisions.revision_no', 'question_reports.category',
                    'question_reports.description', 'question_reports.created_at', 'question_reports.status'), 'question_reports.id'],
        ];

        foreach ($collections as $name => [$query, $key]) {
            $write(',"'.$name.'":[');
            $separator = '';
            foreach ($query->addSelect($key.' as export_cursor')->lazyById(500, $key, 'export_cursor') as $row) {
                $fields = (array) $row;
                unset($fields['export_cursor']);
                $write($separator.json_encode($fields, JSON_THROW_ON_ERROR));
                $separator = ',';
            }
            $write(']');
        }
        $write('}');
    }
}
