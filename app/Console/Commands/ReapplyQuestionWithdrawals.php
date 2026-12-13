<?php

namespace App\Console\Commands;

use App\Actions\Editorial\RestrictEditorialMedia;
use App\Actions\Privacy\RecoveryLedger;
use App\Models\Question;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ReapplyQuestionWithdrawals extends Command
{
    protected $signature = 'questions:reapply-withdrawals {--force : Confirma a execução no banco restaurado isolado}';

    protected $description = 'Reaplica as retiradas registradas após restaurar um backup';

    public function handle(RecoveryLedger $ledger, RestrictEditorialMedia $media): int
    {
        if ($this->option('force') !== true) {
            return self::FAILURE;
        }

        foreach ($ledger->records('question') as $key => $time) {
            DB::transaction(function () use ($key, $time): void {
                $question = Question::query()->where('public_id', $key)->lockForUpdate()->first();
                if ($question !== null && $question->visibility !== 'withdrawn') {
                    $question->visibility = 'withdrawn';
                    $question->content_state_version++;
                    $question->save();
                    DB::table('question_withdrawal_replays')->insert([
                        'question_id' => $question->id, 'withdrawn_at' => $time, 'reapplied_at' => now(),
                    ]);
                }
            }, 3);
        }

        foreach ($ledger->records('media') as $key => $time) {
            $media->reapply($key, CarbonImmutable::parse($time));
        }

        return self::SUCCESS;
    }
}
