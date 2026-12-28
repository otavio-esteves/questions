<?php

use App\Actions\Account\UpdateTimezone;
use App\Actions\Editorial\CreateQuestionRevision;
use App\Actions\Editorial\ManageQuestionReview;
use App\Actions\Editorial\PublishQuestionRevision;
use App\Actions\Editorial\RestrictEditorialMedia;
use App\Actions\Editorial\SaveQuestionDraft;
use App\Actions\Editorial\StoreEditorialMedia;
use App\Actions\Exam\ExamSession;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Practice\PracticeItem;
use App\Actions\Practice\StartStudySession;
use App\Actions\Privacy\AccountPrivacy;
use App\Enums\UserRole;
use App\Models\LearningObjective;
use App\Models\User;
use App\Study\StudyActor;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

uses(DatabaseMigrations::class);

function blockedStudyProcess(string $operation, User $user, string $session = '', string $option = ''): Process
{
    $label = 'questions-test-'.Str::random(12);
    $path = storage_path('framework/testing/disks/privacy');
    $process = new Process([
        PHP_BINARY, base_path('tests/Fixtures/study-concurrency.php'), $operation, $label, (string) $user->id, $session, $option,
    ], base_path(), ['APP_ENV' => 'testing', 'QUEUE_CONNECTION' => 'database', 'QUESTIONS_PRIVACY_PATH' => $path], timeout: 25);
    $process->start();

    $until = hrtime(true) + 10_000_000_000;
    while ($process->isRunning() && hrtime(true) < $until) {
        DB::select('select pg_stat_clear_snapshot()');
        if (DB::selectOne('select pid from pg_stat_activity where application_name = ? and cardinality(pg_blocking_pids(pid)) > 0', [$label]) !== null) {
            return $process;
        }
        usleep(20_000);
    }

    $process->stop(0);
    throw new RuntimeException("O processo $operation não aguardou o lock esperado. ".$process->getErrorOutput().' '.$process->getOutput());
}

function studyProcessResult(Process $process): array
{
    $process->wait();
    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

beforeEach(function (): void {
    Storage::fake('privacy');
    config(['queue.default' => 'database']);
});

it('revalida fuso, senha, sessão HTTP e submissão depois de esperar pela exclusão', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    publishCatalogDraft(catalogDraft('Treino concorrente com exclusão'));
    $user = User::factory()->create()->refresh();
    $practice = app(StartStudySession::class)->handle(StudyActor::forUser($user), ['count' => 1]);
    $sessionId = Str::random(40);

    [$timezone, $reset, $session, $submit, $reconcile] = DB::transaction(function () use ($user, $practice, $sessionId): array {
        app(AccountPrivacy::class)->requestErasure($user);

        return [
            blockedStudyProcess('timezone', $user),
            blockedStudyProcess('reset', $user),
            blockedStudyProcess('session', $user, $sessionId),
            blockedStudyProcess('submit', $user, $practice->public_id),
            blockedStudyProcess('reconcile', $user),
        ];
    });

    expect(studyProcessResult($timezone))->toBe(['status' => 403])
        ->and(studyProcessResult($reset))->toBe(['errors' => ['email']])
        ->and(studyProcessResult($session))->toBe(['result' => null])
        ->and(studyProcessResult($submit))->toBe(['status' => 403])
        ->and(studyProcessResult($reconcile))->toBe(['status' => 403]);
    $this->assertDatabaseMissing('sessions', ['id' => $sessionId]);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'timezone' => 'America/Sao_Paulo', 'password' => $user->password]);
    $this->assertDatabaseCount('attempts', 0);
});

it('reutiliza a sessão criada por outro processo com a mesma intenção de início', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    publishCatalogDraft(catalogDraft('Treino concorrente'));
    $user = User::factory()->create();
    $intent = (string) Str::uuid();
    [$session, $process] = DB::transaction(function () use ($user, $intent): array {
        $session = app(StartStudySession::class)->handle(StudyActor::forUser($user), ['count' => 1, 'request_id' => $intent]);

        return [$session, blockedStudyProcess('start', $user, $intent)];
    });
    expect(studyProcessResult($process))->toBe(['result' => $session->public_id]);
    $this->assertDatabaseCount('study_sessions', 1);
    $this->assertDatabaseCount('session_items', 1);
});

it('impede que uma requisição anterior à redefinição de senha recrie a sessão', function (): void {
    $user = User::factory()->create();
    $id = Str::random(40);
    $process = DB::transaction(function () use ($user, $id): Process {
        DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
        $process = blockedStudyProcess('session', $user, $id);
        app(ResetUserPassword::class)->reset($user, [
            'password' => 'senha-ficticia-nova', 'password_confirmation' => 'senha-ficticia-nova',
        ]);

        return $process;
    });
    expect(studyProcessResult($process))->toBe(['result' => null]);
    $this->assertDatabaseMissing('sessions', ['id' => $id]);
});

it('conserva uma escrita aceita antes da confirmação concorrente da exclusão', function (): void {
    $user = User::factory()->create()->refresh();
    $process = DB::transaction(function () use ($user): Process {
        app(UpdateTimezone::class)->handle($user, 'America/Manaus');

        return blockedStudyProcess('erase', $user);
    });

    expect(studyProcessResult($process))->toBe(['result' => null]);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'timezone' => 'America/Manaus', 'account_status' => 'deletion_pending']);
});

it('ignora no scheduler o dono excluído enquanto aguardava o lock e fecha o restante', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    publishCatalogDraft(catalogDraft('Simulado concorrente com exclusão'));
    $first = User::factory()->create()->refresh();
    $other = User::factory()->create();
    $start = app(StartStudySession::class);
    $exams = [
        $start->handle(StudyActor::forUser($first), ['count' => 1, 'duration' => 5], 'exam'),
        $start->handle(StudyActor::forUser($other), ['count' => 1, 'duration' => 5], 'exam'),
    ];
    DB::table('study_sessions')->update(['expires_at' => DB::raw('clock_timestamp()')]);

    $worker = DB::transaction(function () use ($first): Process {
        app(AccountPrivacy::class)->requestErasure($first);

        return blockedStudyProcess('expire', $first);
    });

    expect(studyProcessResult($worker))->toBe(['result' => 0]);
    $this->assertDatabaseMissing('exam_results', ['session_id' => $exams[0]->id]);
    $this->assertDatabaseHas('exam_results', ['session_id' => $exams[1]->id, 'blank' => 1]);
});

it('usa a hora após o lock quando o save começa antes do prazo e expira na espera', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    publishCatalogDraft(catalogDraft('Prazo de simulado após espera'));
    $user = User::factory()->create();
    $exam = app(StartStudySession::class)->handle(StudyActor::forUser($user), ['count' => 1, 'duration' => 5], 'exam');
    $option = $exam->items()->sole()->revision->options()->where('is_correct', true)->sole()->public_id;

    $worker = DB::transaction(function () use ($user, $exam, $option): Process {
        User::query()->whereKey($user->id)->lockForUpdate()->sole();
        $process = blockedStudyProcess('save', $user, $exam->public_id, $option);
        DB::table('study_sessions')->where('id', $exam->id)->update(['expires_at' => DB::raw('clock_timestamp()')]);

        return $process;
    });

    expect(studyProcessResult($worker))->toBe(['result' => 'expired']);
    $this->assertDatabaseHas('exam_results', ['session_id' => $exam->id, 'blank' => 1, 'correct' => 0]);
    $this->assertDatabaseHas('study_sessions', ['id' => $exam->id, 'status' => 'expired']);
});

it('serializa salvar e finalizar nas duas ordens sem reescrever a tentativa', function (bool $saveFirst): void {
    $this->seed(EditorialLaboratorySeeder::class);
    publishCatalogDraft(catalogDraft('Personalização simultânea do simulado'));
    $user = User::factory()->create();
    $actor = StudyActor::forUser($user);
    $exam = app(StartStudySession::class)->handle($actor, ['count' => 1], 'exam');
    $option = $exam->items()->sole()->revision->options()->where('is_correct', true)->sole()->public_id;

    $worker = DB::transaction(function () use ($actor, $user, $exam, $option, $saveFirst): Process {
        $action = app(ExamSession::class);
        if ($saveFirst) {
            expect($action->save($actor, $exam->public_id, 1, 0, $option, false, (string) Str::uuid()))->toBe('saved');

            return blockedStudyProcess('finalize', $user, $exam->public_id);
        }

        expect($action->finalize($actor, $exam->public_id, true))->toBe('result');

        return blockedStudyProcess('save', $user, $exam->public_id, $option);
    });

    expect(studyProcessResult($worker))->toBe(['result' => $saveFirst ? 'result' : 'closed']);
    $this->assertDatabaseCount('attempts', 1);
    $this->assertDatabaseHas('exam_results', ['session_id' => $exam->id, 'correct' => (int) $saveFirst, 'blank' => (int) ! $saveFirst]);
})->with([true, false]);

it('finaliza revisão pinada e reconcilia a agenda depois da publicação concorrente', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $old = catalogDraft('Geração original para corrida de publicação');
    publishCatalogDraft($old);
    $user = User::factory()->create();
    $actor = StudyActor::forUser($user);
    $start = app(StartStudySession::class);
    $practice = $start->handle($actor, ['count' => 1]);
    app(PracticeItem::class)->submit($actor, $practice->public_id, 1, (string) Str::uuid(), 'unknown', null);

    $exam = $start->handle($actor, ['count' => 1], 'exam');
    $option = $old->options()->where('is_correct', true)->sole();
    expect(app(ExamSession::class)->save($actor, $exam->public_id, 1, 0, $option->public_id, false, (string) Str::uuid()))->toBe('saved');
    $draft = app(CreateQuestionRevision::class)->handle(catalogActor(UserRole::Author), $old);
    $draft->forceFill(['stem_md' => 'Geração nova para corrida de publicação'])->save();

    [$finish, $reconcile] = DB::transaction(function () use ($draft, $user, $exam): array {
        publishCatalogDraft($draft);

        return [
            blockedStudyProcess('finalize', $user, $exam->public_id),
            blockedStudyProcess('reconcile', $user),
        ];
    });

    expect(studyProcessResult($finish))->toBe(['result' => 'result'])
        ->and(studyProcessResult($reconcile))->toBe(['result' => false]);
    $this->assertDatabaseHas('attempts', [
        'session_item_id' => $exam->items()->sole()->id, 'revision_id' => $old->id,
        'outcome' => 'correct', 'learning_generation' => 1, 'current_generation_at_accept' => 2,
    ]);
    $this->assertDatabaseHas('exam_results', ['session_id' => $exam->id, 'correct' => 1]);
    $this->assertDatabaseHas('review_cards', ['user_id' => $user->id, 'question_id' => $old->question_id, 'stage' => 0, 'learning_generation' => 2]);
});

it('expira a leitura de treino após o lock e impede a resposta concorrente tardia', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    publishCatalogDraft(catalogDraft('Treino concorrente no vencimento'));
    $user = User::factory()->create();
    $practice = app(StartStudySession::class)->handle(StudyActor::forUser($user), ['count' => 1]);

    [$read, $submit] = DB::transaction(function () use ($user, $practice): array {
        User::query()->whereKey($user->id)->lockForUpdate()->sole();
        $read = blockedStudyProcess('read-practice', $user, $practice->public_id);
        $submit = blockedStudyProcess('submit', $user, $practice->public_id);
        DB::table('study_sessions')->where('id', $practice->id)->update(['expires_at' => DB::raw('clock_timestamp()')]);

        return [$read, $submit];
    });

    expect(studyProcessResult($read))->toBe(['result' => 'expired'])
        ->and(studyProcessResult($submit))->toBe(['result' => 1]);
    $this->assertDatabaseHas('study_sessions', ['id' => $practice->id, 'status' => 'expired']);
    $this->assertDatabaseEmpty('attempts');
    $this->assertDatabaseEmpty('review_events');
});

it('atribui uma sequência de revisão a cada tentativa em sessões simultâneas', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $revision = catalogDraft('Questão de revisão em duas sessões');
    publishCatalogDraft($revision);
    $user = User::factory()->create();
    $actor = StudyActor::forUser($user);
    $start = app(StartStudySession::class);
    $first = $start->handle($actor, ['count' => 1]);
    $second = $start->handle($actor, ['count' => 1]);

    $worker = DB::transaction(function () use ($actor, $first, $user, $second): Process {
        app(PracticeItem::class)->submit($actor, $first->public_id, 1, (string) Str::uuid(), 'unknown', null);

        return blockedStudyProcess('submit', $user, $second->public_id);
    });
    expect(studyProcessResult($worker))->toHaveKey('result');
    expect(DB::table('review_events')->where('user_id', $user->id)->orderBy('sequence')->pluck('sequence')->all())->toBe([1, 2]);
    $this->assertDatabaseCount('attempts', 2);
    $this->assertDatabaseHas('review_cards', ['user_id' => $user->id, 'question_id' => $revision->question_id, 'stage' => 0]);
});

it('serializa publicação e retirada de mídia em ambas as ordens', function (bool $publishFirst): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $author = catalogActor(UserRole::Author);
    $publisher = catalogActor(UserRole::Admin);
    $moderator = User::factory()->create(['role' => UserRole::Admin, 'editorial_identity' => (string) Str::uuid()]);
    $image = app(StoreEditorialMedia::class)->handle($author, [
        'image' => UploadedFile::fake()->image('fixture.png', 24, 24), 'license_code' => 'CC0-1.0',
        'rights_evidence' => 'Fixture sintética para teste', 'attribution' => 'Laboratório',
    ]);
    $revision = app(SaveQuestionDraft::class)->handle($author, [
        'objective_id' => LearningObjective::query()->where('key', 'multiplos-de-quatro')->sole()->id,
        'difficulty' => 'easy', 'stem' => "Escolha a alternativa.\n\n![Figura fictícia](asset:$image)",
        'explanation' => 'A opção A é a adequada.',
        'options' => [['text' => 'A', 'explanation' => 'Certa.'], ['text' => 'B', 'explanation' => 'Errada.']],
        'correct' => 0, 'reference_title' => 'Referência', 'reference_locator' => 'Derivação',
        'license_code' => 'CC0-1.0', 'rights_evidence' => 'Fixture sintética para teste', 'attribution' => 'Laboratório',
    ]);
    $reviews = app(ManageQuestionReview::class);
    $reviews->submit($author, $revision, $revision->draft_version);
    $revision->refresh();
    $reviews->decide(catalogActor(UserRole::Reviewer), $revision, [
        'verdict' => 'approved', 'reviewed_hash' => $revision->content_hash,
        'checklist' => array_fill_keys(array_keys(ManageQuestionReview::CHECKLIST), true),
    ]);

    $worker = DB::transaction(function () use ($publishFirst, $publisher, $moderator, $revision, $image): Process {
        if ($publishFirst) {
            app(PublishQuestionRevision::class)->handle($publisher, $revision, $revision->content_hash);

            return blockedStudyProcess('withdraw', $moderator, $image);
        }

        app(RestrictEditorialMedia::class)->handle($moderator, $image, 'Retirada em teste concorrente');

        return blockedStudyProcess('publish', $publisher, (string) $revision->id, $revision->content_hash);
    });

    expect(studyProcessResult($worker))->toBe($publishFirst ? ['result' => null] : ['errors' => ['media']]);
    $this->assertDatabaseHas('question_revisions', [
        'id' => $revision->id, 'status' => $publishFirst ? 'published' : 'approved', 'validity' => $publishFirst ? 'annulled' : 'valid',
    ]);
    $this->assertDatabaseHas('media_withdrawals', ['asset_id' => $image]);
})->with([true, false]);
