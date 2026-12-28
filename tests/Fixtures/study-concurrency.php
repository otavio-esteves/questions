<?php

use App\Actions\Account\UpdateTimezone;
use App\Actions\Editorial\PublishQuestionRevision;
use App\Actions\Editorial\RestrictEditorialMedia;
use App\Actions\Exam\ExamSession;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Practice\PracticeItem;
use App\Actions\Practice\StartStudySession;
use App\Actions\Privacy\AccountPrivacy;
use App\Actions\Review\ReviewAgenda;
use App\Models\QuestionRevision;
use App\Models\User;
use App\Study\StudyActor;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || $app->configurationIsCached()) {
    throw new RuntimeException('O processo concorrente exige o banco de teste isolado.');
}

[$operation, $label, $userId, $examId, $option] = array_slice($argv, 1);
DB::statement("select set_config('application_name', ?, false)", [$label]);
DB::statement("set lock_timeout = '15s'");
$user = User::query()->findOrFail($userId);
$sessionId = (string) $examId;

try {
    $result = match ($operation) {
        'timezone' => app(UpdateTimezone::class)->handle($user, 'America/Manaus'),
        'reset' => app(ResetUserPassword::class)->reset($user, [
            'password' => 'senha-nova-ficticia', 'password_confirmation' => 'senha-nova-ficticia',
        ]),
        'session' => (function () use ($user, $sessionId): void {
            config(['session.driver' => 'database']);
            Auth::setUser($user);
            Session::driver()->setId($sessionId);
            Session::put('teste', true);
            Session::save();
        })(),
        'erase' => app(AccountPrivacy::class)->requestErasure($user),
        'expire' => app(Kernel::class)->call('questions:expire-exams'),
        'save' => app(ExamSession::class)->save(StudyActor::forUser($user), $sessionId, 1, 0, $option, false, (string) Str::uuid()),
        'finalize' => app(ExamSession::class)->finalize(StudyActor::forUser($user), $sessionId, true),
        'reconcile' => app(ReviewAgenda::class)->refresh($user),
        'submit' => app(PracticeItem::class)->submit(StudyActor::forUser($user), $sessionId, 1, (string) Str::uuid(), 'unknown', null),
        'start' => app(StartStudySession::class)->handle(StudyActor::forUser($user), ['count' => 1, 'request_id' => $sessionId])->public_id,
        'read-practice' => app(PracticeItem::class)->view(StudyActor::forUser($user), $sessionId)['phase'],
        'publish' => app(PublishQuestionRevision::class)->handle($user, QuestionRevision::query()->findOrFail($sessionId), $option),
        'withdraw' => app(RestrictEditorialMedia::class)->handle($user, $sessionId, 'Retirada em teste concorrente'),
        default => throw new RuntimeException('Operação de teste desconhecida.'),
    };
    echo json_encode(['result' => $result], JSON_THROW_ON_ERROR);
} catch (HttpExceptionInterface $error) {
    echo json_encode(['status' => $error->getStatusCode()], JSON_THROW_ON_ERROR);
} catch (ValidationException $error) {
    echo json_encode(['errors' => array_keys($error->errors())], JSON_THROW_ON_ERROR);
}
