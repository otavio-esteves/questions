<?php

namespace App\Console\Commands;

use App\Actions\Exam\ExamSession;
use App\Models\StudySession;
use App\Models\User;
use App\Study\StudyActor;
use Illuminate\Console\Command;

final class ExpireExams extends Command
{
    protected $signature = 'questions:expire-exams';

    protected $description = 'Finaliza os simulados com prazo encerrado';

    public function handle(ExamSession $exams): int
    {
        $sessions = StudySession::query()->where('mode', 'exam')->where('status', 'active')
            ->whereRaw('expires_at <= clock_timestamp()')->orderBy('expires_at')->limit(100)->get();
        $users = User::query()->whereIn('id', $sessions->pluck('user_id')->all())->where('account_status', 'active')
            ->whereNotNull('email_verified_at')->get()->keyBy('id');
        foreach ($sessions as $session) {
            $owner = $users->get($session->user_id);
            if ($owner !== null) {
                $exams->expireDue(StudyActor::forUser($owner), $session->public_id);
            }
        }

        return self::SUCCESS;
    }
}
