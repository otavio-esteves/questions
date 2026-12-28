<?php

namespace App\Console\Commands;

use App\Actions\Exam\ExamSession;
use App\Enums\UserRole;
use App\Models\StudySession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ExpireExams extends Command
{
    protected $signature = 'questions:expire-exams';

    protected $description = 'Finaliza os simulados com prazo encerrado';

    public function handle(ExamSession $exams): int
    {
        $sessions = DB::transaction(function () {
            $due = 'coalesce(study_sessions.expiry_retry_at, study_sessions.expires_at)';
            $sessions = StudySession::query()->leftJoin('users', 'users.id', '=', 'study_sessions.user_id')
                ->leftJoin('guest_actors', 'guest_actors.id', '=', 'study_sessions.guest_actor_id')
                ->where('mode', 'exam')->where('status', 'active')
                ->where(fn ($owners) => $owners->where('users.account_status', 'active')
                    ->when(config('questions.preview_papers'),
                        fn ($users) => $users->where('users.role', UserRole::Student->value),
                        fn ($users) => $users->whereNotNull('users.email_verified_at'))
                    ->orWhereRaw('guest_actors.expires_at > statement_timestamp()'))
                ->whereRaw('study_sessions.expires_at <= statement_timestamp()')
                ->whereRaw("$due <= statement_timestamp()")
                ->orderByRaw($due)->orderBy('study_sessions.id')->limit(100)->lock('FOR UPDATE OF study_sessions SKIP LOCKED')
                ->get(['study_sessions.id', 'study_sessions.user_id', 'study_sessions.guest_actor_id']);

            StudySession::query()->whereKey($sessions->modelKeys())
                ->update(['expiry_retry_at' => DB::raw("statement_timestamp() + interval '5 minutes'")]);

            return $sessions;
        }, 3);

        $failures = 0;
        foreach ($sessions as $session) {
            try {
                $exams->expireDue($session->user_id, $session->id, $session->guest_actor_id);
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
