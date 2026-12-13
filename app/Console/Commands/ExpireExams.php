<?php

namespace App\Console\Commands;

use App\Actions\Exam\ExamSession;
use App\Models\StudySession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ExpireExams extends Command
{
    protected $signature = 'questions:expire-exams';

    protected $description = 'Finaliza os simulados com prazo encerrado';

    public function handle(ExamSession $exams): int
    {
        $sessions = StudySession::query()->join('users', 'users.id', '=', 'study_sessions.user_id')
            ->where('mode', 'exam')->where('status', 'active')->where('users.account_status', 'active')
            ->whereNotNull('users.email_verified_at')->whereRaw('expires_at <= statement_timestamp()')
            ->orderBy('expires_at')->orderBy('study_sessions.id')->limit(100)->get(['study_sessions.id', 'study_sessions.user_id']);

        $failures = 0;
        foreach ($sessions as $session) {
            try {
                $exams->expireDue($session->user_id, $session->id);
            } catch (Throwable $error) {
                $failures++;
                Log::error('Falha ao expirar simulado.', ['session_id' => $session->id, 'exception_type' => $error::class]);
            }
        }

        if ($failures > 0) {
            $this->error("Falhas ao expirar simulados neste lote: $failures.");
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
