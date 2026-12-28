<?php

use App\Actions\Exam\ExamSession;
use App\Actions\Practice\StartStudySession;
use App\Editorial\EditorialRevision;
use App\Http\Middleware\EnsureAccountAccess;
use App\Livewire\ExamRoom;
use App\Livewire\PracticeSession;
use App\Models\GuestActor;
use App\Models\StudySession;
use App\Models\User;
use App\Study\StudyActor;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    publishCatalogDraft(catalogDraft('Problema de simulado A'));
    publishCatalogDraft(catalogDraft('Problema de simulado B'));
    $this->student = User::factory()->create();
    $this->actor = practiceActor($this->student);
});

it('reconhece o reenvio do simulado antes de verificar a cota e isola a intenção por conta', function (): void {
    $this->actingAs($this->student);
    $input = ['count' => 1, 'duration' => 5, 'request_id' => (string) Str::uuid()];
    $first = $this->post(route('exam.start'), $input)->assertRedirect();
    for ($i = 0; $i < 4; $i++) {
        $this->post(route('exam.start'), ['request_id' => (string) Str::uuid()] + $input)->assertRedirect();
    }
    $this->post(route('exam.start'), $input)->assertRedirect($first->headers->get('Location'));
    $this->post(route('exam.start'), ['duration' => 10] + $input)->assertConflict();
    $this->assertDatabaseCount('study_sessions', 5);
    $this->actingAs(User::factory()->create())->post(route('exam.start'), $input)->assertRedirect();
    $this->assertDatabaseCount('study_sessions', 6);
});

it('corrige o simulado temporário de visitante na prévia e protege a sessão de outros visitantes', function (): void {
    $guest = new GuestActor;
    $guest->forceFill(['secret_hash' => hash('sha256', Str::random(32)), 'expires_at' => now()->addDay()])->save();
    $actor = StudyActor::forGuest($guest);
    $start = app(StartStudySession::class);
    $exam = app(ExamSession::class);
    config(['questions.public_preview' => true, 'questions.preview_papers' => true,
        'questions.preview_authorization' => 'Autorização de teste']);
    foreach (['A', 'B'] as $item) {
        $draft = catalogOfficialDraft('Questão '.$item, 'Prova de teste');
        $draft->forceFill(['license_code' => 'permission-specific', 'rights_evidence' => 'Autorização de teste']);
        $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
        publishCatalogDraft($draft);
    }
    $session = $start->handle($actor, ['exam' => 'Prova de teste', 'count' => 2, 'duration' => 5], 'exam');
    $first = $session->items()->where('position', 1)->sole();
    $correct = $first->revision->options()->where('is_correct', true)->sole();
    expect($exam->save($actor, $session->public_id, 1, 0, $correct->public_id, false, (string) Str::uuid()))->toBe('saved');
    expect($exam->view($actor, $session->public_id, 1, true))->not->toHaveKey('explanation');
    $other = new GuestActor;
    $other->forceFill(['secret_hash' => hash('sha256', Str::random(32)), 'expires_at' => now()->addDay()])->save();
    expect(fn () => $exam->view(StudyActor::forGuest($other), $session->public_id, 1))
        ->toThrow(NotFoundHttpException::class);
    DB::table('study_sessions')->where('id', $session->id)->update(['expires_at' => DB::raw('clock_timestamp()')]);
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseHas('exam_results', ['session_id' => $session->id, 'correct' => 1, 'blank' => 1]);
    $this->assertDatabaseEmpty('review_events');
    expect($exam->view($actor, $session->public_id, 1, true))->toHaveKey('explanation');
    $active = $start->handle($actor, ['count' => 1], 'exam');
    config(['questions.preview_authorization' => 'Outro lote']);
    $correction = $exam->view($actor, $session->public_id, 1, true);
    expect($correction['original']['correct'])->toBe(1)
        ->and($correction['current']['invalid'])->toBe(2)
        ->and($correction)->not->toHaveKeys(['stem', 'explanation', 'options', 'prompt_media']);
    expect($exam->view($actor, $active->public_id, 1)['phase'])->toBe('unavailable');
    expect($exam->save($actor, $active->public_id, 1, 0, null, false, (string) Str::uuid()))->toBe('unavailable');
    config(['questions.preview_papers' => false, 'questions.preview_authorization' => null]);
    expect($first->revision->availableForStudy())->toBeFalse();
    expect(fn () => $exam->view($actor, $session->public_id, 1, true))->toThrow(HttpException::class);
});

it('registra estudo pessoal e expira simulados de estudantes da prévia sem e-mail confirmado', function (): void {
    config(['questions.public_preview' => true, 'questions.preview_papers' => true, 'questions.preview_authorization' => 'Teste']);
    $draft = catalogOfficialDraft('Questão de estudo da prévia', 'Prova de teste');
    $draft->forceFill(['license_code' => 'permission-specific', 'rights_evidence' => 'Teste']);
    $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
    publishCatalogDraft($draft);

    $student = User::factory()->unverified()->create();
    $this->actingAs($student)->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $session = StudySession::query()->sole();
    expect($session->user_id)->toBe($student->id)->and($session->guest_actor_id)->toBeNull();
    Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])
        ->call('unknown')->call('saveBookmark')->assertSeeText('Questão salva nos favoritos.');
    foreach (['study.history', 'study.bookmarks', 'study.errors', 'review.index'] as $page) {
        $this->get(route($page))->assertOk()->assertSeeText('Questão de estudo da prévia');
    }
    $this->post(route('review.suspend', $draft->question->public_id))->assertRedirect(route('review.index'));
    $this->get(route('review.index'))->assertSeeText('Suspensa');
    $this->assertDatabaseHas('attempts', ['user_id' => $student->id, 'kind' => 'unknown']);
    $this->assertDatabaseHas('review_cards', ['user_id' => $student->id, 'question_id' => $draft->question_id]);

    $exam = app(StartStudySession::class)->handle(StudyActor::forUser($student), ['count' => 1, 'duration' => 5], 'exam');
    DB::table('study_sessions')->where('id', $exam->id)->update(['expires_at' => DB::raw('clock_timestamp()')]);
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseHas('exam_results', ['session_id' => $exam->id, 'blank' => 1]);
    $this->assertDatabaseHas('study_sessions', ['id' => $exam->id, 'status' => 'expired']);
    expect($student->refresh()->hasVerifiedEmail())->toBeFalse();
    $this->actingAs(User::factory()->unverified()->create())->get(route('practice.show', $session->public_id))->assertNotFound();
    $this->get(route('study.history'))->assertDontSeeText('Questão de estudo da prévia');
});

it('mantém a retomada na prévia após inatividade e encerra o acesso no vencimento do visitante', function (?int $duration): void {
    config([
        'questions.public_preview' => true, 'questions.preview_papers' => true, 'questions.preview_authorization' => 'Teste',
        'session.driver' => 'database', 'session.lifetime' => 120, 'session.expire_on_close' => true,
    ]);
    $this->withoutMiddleware([Authenticate::class, EnsureAccountAccess::class]);
    $draft = catalogOfficialDraft('Questão de retomada', 'Prova de teste');
    $draft->forceFill(['license_code' => 'permission-specific', 'rights_evidence' => 'Teste']);
    $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
    publishCatalogDraft($draft);

    $response = $this->post(route('exam.start'), ['exam' => 'Prova de teste', 'count' => 1, 'duration' => $duration]);
    $exam = StudySession::query()->sole();
    $guest = GuestActor::query()->sole();
    $url = route('exam.show', $exam->public_id);
    $response->assertRedirect($url);
    $cookie = $response->getCookie(config('session.cookie'));
    expect($cookie->getExpiresTime())->toBeGreaterThanOrEqual($guest->expires_at->timestamp);

    $this->withCookie($cookie->getName(), $cookie->getValue());
    $updated = DB::table('sessions')->where('id', $cookie->getValue())->update(['last_activity' => now()->subMinutes(121)->timestamp]);
    expect($updated)->toBe(1);
    Session::forgetDrivers();
    $this->get(route('exam.index'))->assertOk()->assertSee($url)->assertSeeText('Continuar simulado');
    $this->get(route('study.selection'))->assertOk()->assertSee($url)
        ->assertSeeTextInOrder(['Prova de teste', 'Questão 1 de 1', 'Continuar simulado', 'O que você quer estudar?']);
    $this->get(route('practice.index'))->assertOk()->assertSee($url)->assertSeeText('Continuar simulado')
        ->assertDontSeeText('Nenhuma sessão em andamento.');
    $this->get($url)->assertOk()->assertSeeText('Questão de retomada');

    $this->travelTo($guest->expires_at);
    $this->get($url)->assertNotFound();
    $this->get(route('exam.index'))->assertOk()->assertDontSee($url);
    $this->get(route('study.selection'))->assertOk()->assertDontSee($url);
})->with([330, null]);

it('limita a três sessões de visitante somando treinos e simulados e libera a vaga ao finalizar', function (): void {
    config(['questions.public_preview' => true, 'questions.preview_papers' => true, 'questions.preview_authorization' => 'Teste']);
    $this->withoutMiddleware([Authenticate::class, EnsureAccountAccess::class]);
    $draft = catalogOfficialDraft('Questão de limite', 'Prova de teste');
    $draft->forceFill(['license_code' => 'permission-specific', 'rights_evidence' => 'Teste']);
    $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
    publishCatalogDraft($draft);
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $this->post(route('exam.start'), ['count' => 1])->assertRedirect();
    $this->post(route('exam.start'), ['count' => 1])->assertRedirect();
    foreach (['practice.start', 'exam.start'] as $route) {
        $this->post(route($route), ['count' => 1])->assertRedirect(route('practice.index'))->assertSessionHasErrors('sessions');
    }
    $this->assertDatabaseCount('study_sessions', 3);
    $first = StudySession::query()->where('mode', 'practice')->sole();
    $this->post(route('practice.abandon', $first->public_id))->assertRedirect();
    $this->post(route('exam.start'), ['count' => 1])->assertRedirect();
    $this->assertDatabaseCount('study_sessions', 4);
});

it('limita o cronômetro à validade do visitante e mantém a opção sem tempo', function (): void {
    config(['questions.public_preview' => true, 'questions.preview_papers' => true, 'questions.preview_authorization' => 'Teste']);
    $draft = catalogOfficialDraft('Questão de duração', 'Prova de teste');
    $draft->forceFill(['license_code' => 'permission-specific', 'rights_evidence' => 'Teste']);
    $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
    publishCatalogDraft($draft);
    $guest = new GuestActor;
    $token = Str::random(32);
    $guest->forceFill(['secret_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(2)])->save();
    $actor = StudyActor::forGuest($guest);
    $start = app(StartStudySession::class);
    expect(fn () => $start->handle($actor, ['count' => 1, 'duration' => 5], 'exam'))->toThrow(ValidationException::class);
    $this->assertDatabaseEmpty('study_sessions');
    $time = now();
    expect(StartStudySession::guestMinutes($time, $time->addMinutes(5)))->toBe(4)
        ->and(StartStudySession::guestMinutes($time, $time->addMinutes(5)->addMicrosecond()))->toBe(5);
    $this->withoutMiddleware([Authenticate::class, EnsureAccountAccess::class]);
    $this->get(route('exam.index'))->assertOk()->assertSeeText('por até sete dias');
    $this->withSession(['study_guest_token' => $token])->get(route('exam.index'))->assertOk()
        ->assertSeeText('Restam menos de cinco minutos')->assertDontSee('name="duration"', false);
    $session = $start->handle($actor, ['count' => 1], 'exam');
    expect($session->expires_at)->toBeNull();
    $practice = $start->handle($actor, ['count' => 1]);
    expect($practice->expires_at->equalTo($guest->expires_at))->toBeTrue();
    $guest->forceFill(['expires_at' => now()->addMinutes(10)])->save();
    $timed = $start->handle($actor, ['count' => 1, 'duration' => 5], 'exam');
    expect($timed->expires_at->lt($guest->expires_at))->toBeTrue();
});

it('oferece simulado opcional sem tempo, fixa itens e protege a sessão e a correção', function (): void {
    $this->post(route('exam.start'), ['count' => 2])->assertRedirect(route('login'));
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 3])->assertSessionHasErrors('count');
    $this->assertDatabaseCount('study_sessions', 0);
    $this->post(route('exam.start'), ['count' => 2])->assertRedirect();
    $session = StudySession::query()->sole();
    expect($session->expires_at)->toBeNull()->and($session->items()->count())->toBe(2);
    $first = $session->items()->where('position', 1)->sole();
    $correct = $first->revision->options()->where('is_correct', true)->sole();
    $this->get(route('exam.show', $session->public_id))->assertOk()->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->assertDontSee('Alternativa correta')->assertSeeText('Questões de teste')->assertDontSee('MARCADOR_PRIVADO_DIREITOS');

    Livewire::test(ExamRoom::class, ['publicId' => $session->public_id])->call('seeCorrection')->assertForbidden();
    Livewire::test(ExamRoom::class, ['publicId' => $session->public_id])
        ->set('selection', $correct->public_id)->set('marked', true)
        ->call('save', true)->assertSee('Questão 1 salva.')->assertSet('position', 2)->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    expect($session->fresh()->cursor)->toBe(2);
    $this->assertDatabaseHas('session_items', ['id' => $first->id, 'marked' => true, 'version' => 1, 'selected_option_id' => $correct->id]);
    $this->assertDatabaseCount('attempts', 0);
    $this->actingAs(User::factory()->create())->get(route('exam.show', $session->public_id))->assertNotFound();
});

it('mantém a identificação mista e o contexto original após navegar no simulado', function (): void {
    $this->actingAs($this->student);
    $this->get(route('exam.index'))->assertOk()->assertSeeText('Simulado misto');
    $this->post(route('exam.start'), ['count' => 2])->assertRedirect();
    $session = StudySession::query()->sole();
    $this->get(route('study.selection'))->assertSeeText('Simulado misto');
    Livewire::test(ExamRoom::class, ['publicId' => $session->public_id])->call('jump', 2);
    $this->get(route('study.selection'))->assertSeeTextInOrder(['Simulado misto', 'Questão 2 de 2']);
    $this->get(route('exam.index', ['draft_count' => 5, 'untimed' => 1]))
        ->assertViewHas('defaultCount', 2)->assertSeeText('A quantidade foi ajustada para 2');
});

it('limita a configuração personalizada na tela e na criação', function (): void {
    $this->actingAs($this->student)->get(route('exam.index'))->assertOk()->assertViewHas('maxMinutes', 180);
    $this->post(route('exam.start'), ['count' => 51, 'duration' => 181])->assertSessionHasErrors(['count', 'duration']);
    $this->post(route('exam.start'), ['count' => 1, 'duration' => 180])->assertRedirect();
    $this->assertDatabaseCount('study_sessions', 1);
});

it('trata reenvio e versão de abas diferentes antes do fechamento atômico', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 2, 'duration' => 60])->assertRedirect();
    $session = StudySession::query()->sole();
    $item = $session->items()->orderBy('position')->firstOrFail();
    $option = $item->revision->options()->where('is_correct', true)->sole();
    $exam = app(ExamSession::class);
    $request = (string) Str::uuid();

    expect($exam->save($this->actor, $session->public_id, 1, 0, $option->public_id, true, $request))->toBe('saved');
    expect($exam->save($this->actor, $session->public_id, 1, 0, $option->public_id, true, $request))->toBe('saved');
    expect($exam->save($this->actor, $session->public_id, 1, 0, null, false, (string) Str::uuid()))->toBe('conflict');
    $this->assertDatabaseHas('session_items', ['id' => $item->id, 'version' => 1, 'selected_option_id' => $option->id]);

    expect($exam->finalize($this->actor, $session->public_id, false))->toBe('confirm');
    $this->assertDatabaseCount('attempts', 0);
    expect($exam->finalize($this->actor, $session->public_id, true))->toBe('result');
    expect($exam->finalize($this->actor, $session->public_id, true))->toBe('result');
    $this->assertDatabaseCount('attempts', 2);
    $this->assertDatabaseHas('exam_results', ['session_id' => $session->id, 'correct' => 1, 'blank' => 1]);
    Livewire::test(ExamRoom::class, ['publicId' => $session->public_id])->call('seeCorrection')
        ->assertSeeText('Questões de teste')->assertDontSee('MARCADOR_PRIVADO_DIREITOS');
});

it('retoma a última questão visitada sem salvar respostas nem gravar a navegação da correção', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 2])->assertRedirect();
    $session = StudySession::query()->sole();
    $parameters = ['publicId' => $session->public_id];

    Livewire::test(ExamRoom::class, $parameters)->call('jump', 2)->assertSet('position', 2);
    Livewire::test(ExamRoom::class, $parameters)->assertSet('position', 2)->call('jump', 3)->assertNotFound();
    $this->assertDatabaseHas('study_sessions', ['id' => $session->id, 'cursor' => 2]);
    expect($session->items()->whereNull('saved_at')->count())->toBe(2);
    $this->assertDatabaseCount('attempts', 0);

    app(ExamSession::class)->finalize($this->actor, $session->public_id, true);
    Livewire::test(ExamRoom::class, $parameters)->call('seeCorrection', 2)->call('jump', 1)->assertSet('position', 1);
    $this->assertDatabaseHas('study_sessions', ['id' => $session->id, 'cursor' => 2]);
});

it('mostra indisponibilidade no mapa e confirma apenas quando há branco válido', function (bool $withdrawn): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 2])->assertRedirect();
    $session = StudySession::query()->sole();
    $first = $session->items()->where('position', 1)->sole();
    $second = $session->items()->where('position', 2)->sole();
    $option = $first->revision->options()->where('is_correct', true)->sole();
    if ($withdrawn) {
        DB::table('questions')->where('id', $second->question_id)->update(['visibility' => 'withdrawn']);
    } else {
        DB::table('question_revisions')->where('id', $second->revision_id)->update(['validity' => 'annulled']);
    }

    $exam = app(ExamSession::class);
    expect($exam->finalize($this->actor, $session->public_id, false))->toBe('confirm');
    expect($exam->save($this->actor, $session->public_id, 1, 0, $option->public_id, false, (string) Str::uuid(), true))->toBe('saved');
    Livewire::test(ExamRoom::class, ['publicId' => $session->public_id])
        ->assertSee('Questão indisponível')->assertSee('Questão 2 · Indisponível')->assertSee('0 em branco')
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->call('finish')->assertSee('Resultado do simulado')->assertDontSee('Finalizar com questões em branco?');
    $this->assertDatabaseHas('exam_results', ['session_id' => $session->id, 'correct' => 1, 'blank' => 0, 'invalid' => 1]);
    $this->assertDatabaseCount('review_cards', 1);
    $this->assertDatabaseMissing('review_cards', ['question_id' => $second->question_id]);
})->with(['anulada' => false, 'retirada' => true]);

it('retoma a correção da questão denunciada apenas para o dono após o fechamento', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 2])->assertRedirect();
    $session = StudySession::query()->sole();
    $item = $session->items()->where('position', 2)->sole();
    $params = ['mode' => 'simulado', 'session' => $session->public_id, 'position' => 2];
    $back = route('exam.show', ['session' => $session->public_id, 'questao' => 2]);

    $this->get($back)->assertOk()->assertSee('data-question-position="1"', false)->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $this->get(route('study.report', $params))->assertNotFound();
    expect(app(ExamSession::class)->finalize($this->actor, $session->public_id, true))->toBe('result');
    $this->get(route('study.report', $params))->assertOk()->assertSee($back)->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $this->post(route('study.report.store', $params), [
        'revision' => 1, 'category' => 'error', 'description' => 'Conferir questão do simulado.',
    ])->assertRedirect($back);
    $this->get($back)->assertOk()->assertSee('data-question-position="2"', false)
        ->assertSeeText($item->revision->stem_md)->assertSeeText('Denúncia enviada para análise.');

    DB::table('questions')->where('id', $item->question_id)->update(['visibility' => 'withdrawn']);
    $this->get($back)->assertOk()->assertSeeText('Questão indisponível')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $this->actingAs(User::factory()->create())->get($back)->assertNotFound();
});

it('confirma a expiração antes de responder ao save tardio e mantém a correção reautorizada', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 2, 'duration' => 5])->assertRedirect();
    $session = StudySession::query()->sole();
    $item = $session->items()->orderBy('position')->firstOrFail();
    $correct = $item->revision->options()->where('is_correct', true)->sole();
    $exam = app(ExamSession::class);
    $exam->save($this->actor, $session->public_id, 1, 0, $correct->public_id, false, (string) Str::uuid());

    DB::table('study_sessions')->where('id', $session->id)->update(['expires_at' => DB::raw('clock_timestamp()')]);
    $late = (string) Str::uuid();
    expect($exam->save($this->actor, $session->public_id, 2, 0, null, false, $late))->toBe('expired');
    expect($exam->save($this->actor, $session->public_id, 2, 0, null, false, $late))->toBe('expired');
    $this->assertDatabaseHas('study_sessions', ['id' => $session->id, 'status' => 'expired']);
    $this->assertDatabaseHas('exam_results', ['session_id' => $session->id, 'correct' => 1, 'blank' => 1]);

    DB::table('questions')->where('id', $item->question_id)->update(['visibility' => 'withdrawn']);
    $result = $exam->view($this->actor, $session->public_id, 1, true);
    expect($result['outcome'])->toBe('invalid')->and(isset($result['explanation']))->toBeFalse();
    expect($result['original']['correct'])->toBe(1)->and($result['current']['invalid'])->toBe(1);
    $this->assertDatabaseHas('exam_results', ['session_id' => $session->id, 'correct' => 1, 'invalid' => 0]);
});

it('fecha pelo comando agendado e apresenta nota indisponível quando todas foram anuladas', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 2, 'duration' => 5])->assertRedirect();
    $session = StudySession::query()->sole();
    DB::table('study_sessions')->where('id', $session->id)->update(['expires_at' => DB::raw('clock_timestamp()')]);
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseCount('exam_results', 1);
    DB::table('question_revisions')->whereIn('id', $session->items()->pluck('revision_id'))->update(['validity' => 'annulled']);
    $this->get(route('exam.show', $session->public_id))->assertOk()->assertSeeText('Resultado original')
        ->assertSeeText('Resultado corrigido')->assertSeeText('Nota indisponível')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
});

it('seleciona cem simulados elegíveis por lote e não deixa contas inelegíveis bloquearem os próximos', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 1, 'duration' => 5])->assertRedirect();
    $item = StudySession::query()->sole()->items()->sole();
    $inactive = User::factory()->create(['account_status' => 'deletion_pending']);
    $unverified = User::factory()->unverified()->create();
    DB::insert(<<<'SQL'
        insert into study_sessions (public_id, user_id, mode, status, cursor, item_count, filters, started_at, expires_at)
        select gen_random_uuid(), case when n % 2 = 0 then ?::bigint else ?::bigint end,
            'exam', 'active', 1, 1, '{}', now() - interval '2 days', now() - interval '1 day'
        from generate_series(1, 101) as n
        SQL, [$inactive->id, $unverified->id]);

    $sessions = DB::select(<<<'SQL'
        insert into study_sessions (public_id, user_id, mode, status, cursor, item_count, filters, started_at, expires_at)
        select gen_random_uuid(), ?, 'exam', 'active', 1, 1, '{}', now() - interval '1 hour', now() - interval '30 minutes'
        from generate_series(1, 101) returning id
        SQL, [$this->student->id]);
    DB::table('session_items')->insert(array_map(fn (object $session): array => [
        'session_id' => $session->id, 'position' => 1, 'question_id' => $item->question_id, 'revision_id' => $item->revision_id,
    ], $sessions));

    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseCount('exam_results', 100);
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseCount('exam_results', 101);
    expect(StudySession::query()->whereIn('user_id', [$inactive->id, $unverified->id])->where('status', 'active')->count())->toBe(101);
});

it('continua o lote após uma falha e recupera o simulado sem duplicar o resultado seguinte', function (): void {
    $this->actingAs($this->student);
    foreach ([1, 2] as $count) {
        $this->post(route('exam.start'), ['count' => $count, 'duration' => 5])->assertRedirect();
    }
    $sessions = StudySession::query()->orderBy('id')->get();
    DB::table('study_sessions')->update(['expires_at' => DB::raw('clock_timestamp()')]);
    DB::statement('alter table exam_results add constraint simulated_expiration_failure check (total > 1)');

    $this->artisan('questions:expire-exams')->assertFailed();
    $this->assertDatabaseHas('study_sessions', ['id' => $sessions[0]->id, 'status' => 'active']);
    $this->assertDatabaseMissing('attempts', ['session_item_id' => $sessions[0]->items()->sole()->id]);
    $this->assertDatabaseHas('exam_results', ['session_id' => $sessions[1]->id, 'blank' => 2]);

    DB::statement('alter table exam_results drop constraint simulated_expiration_failure');
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseCount('exam_results', 1);
    DB::table('study_sessions')->where('id', $sessions[0]->id)->update(['expiry_retry_at' => DB::raw('clock_timestamp()')]);
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseHas('exam_results', ['session_id' => $sessions[0]->id, 'blank' => 1]);
    $this->assertDatabaseCount('attempts', 3);
    $this->assertDatabaseCount('exam_results', 2);
});

it('fecha o próximo simulado quando cem anteriores falham e ficam disponíveis para nova tentativa', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 1, 'duration' => 5])->assertRedirect();
    $healthy = StudySession::query()->sole();
    $item = $healthy->items()->sole();
    DB::table('study_sessions')->where('id', $healthy->id)->update(['expires_at' => now()->subMinute()]);

    DB::insert(<<<'SQL'
        with older as (
            insert into study_sessions (public_id, user_id, mode, status, cursor, item_count, filters, started_at, expires_at)
            select gen_random_uuid(), ?, 'exam', 'active', 1, 1, '{}', now() - interval '2 days', now() - interval '1 day'
            from generate_series(1, 100) returning id
        )
        insert into session_items (session_id, position, question_id, revision_id)
        select id, 1, ?, ? from older
        SQL, [$this->student->id, $item->question_id, $item->revision_id]);
    DB::statement('alter table exam_results add constraint simulated_batch_failure check (session_id = '.(int) $healthy->id.')');

    $this->artisan('questions:expire-exams')->assertFailed();
    $this->assertDatabaseCount('exam_results', 0);
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseHas('exam_results', ['session_id' => $healthy->id, 'blank' => 1]);
    expect(StudySession::query()->where('status', 'active')->whereNotNull('expiry_retry_at')->count())->toBe(100);

    DB::statement('alter table exam_results drop constraint simulated_batch_failure');
    $ready = DB::scalar("select date_trunc('second', clock_timestamp() - interval '1 second') + interval '987654 microseconds'");
    DB::table('study_sessions')->where('status', 'active')->update(['expiry_retry_at' => $ready]);
    expect(DB::table('study_sessions')->where('status', 'active')->value('expiry_retry_at'))->toBe($ready);
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseCount('exam_results', 101);
    $this->assertDatabaseCount('attempts', 101);
});
