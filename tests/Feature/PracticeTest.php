<?php

use App\Actions\Editorial\CreateQuestionRevision;
use App\Actions\Practice\PracticeItem;
use App\Enums\UserRole;
use App\Http\StudyActorFromRequest;
use App\Livewire\PracticeSession;
use App\Models\StudySession;
use App\Models\User;
use App\Study\StudyActor;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

function practiceActor(User $user): StudyActor
{
    $request = Request::create('/treino');
    $request->setUserResolver(fn () => $user);

    return StudyActorFromRequest::resolve($request);
}

beforeEach(function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $revision = catalogDraft('Pergunta de treino publicada');
    publishCatalogDraft($revision);
    $this->visibleRevision = $revision->fresh();
});

it('reutiliza o treino ao reenviar o mesmo formulário de visitante, inclusive após perder a resposta', function (): void {
    $html = $this->get(route('catalog.index'))->assertOk()->getContent();
    preg_match('/name="request_id" value="([^"]+)"/', $html, $matches);
    $input = ['count' => 1, 'request_id' => $matches[1]];
    $initial = session()->all();
    $first = $this->post(route('practice.start'), $input)->assertRedirect();
    session()->replace($initial);
    $this->post(route('practice.start'), $input)->assertRedirect($first->headers->get('Location'));
    $this->assertDatabaseCount('guest_actors', 1);
    $this->assertDatabaseCount('study_sessions', 1);
    $this->post(route('practice.start'), ['count' => 2] + $input)->assertConflict();
    $this->post(route('practice.start'), ['request_id' => (string) Str::uuid()] + $input)->assertRedirect();
    $this->assertDatabaseCount('study_sessions', 2);
    session()->flush();
    $this->get($first->headers->get('Location'))->assertNotFound();
});

it('limita o início do treino por sessão antes de persistir um visitante', function (): void {
    $this->withCookie((string) config('session.cookie'), Str::random(40));
    for ($index = 0; $index < 6; $index++) {
        $this->post(route('practice.start'), ['count' => 0])->assertSessionHasErrors('count');
    }

    $this->post(route('practice.start'))->assertTooManyRequests()->assertHeader('Retry-After');
    $this->assertDatabaseCount('guest_actors', 0);
    $this->assertDatabaseCount('study_sessions', 0);

    $this->travel(61)->seconds();
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $this->assertDatabaseCount('study_sessions', 1);
});

it('limita visitantes pelo IP mesmo com sessões novas e deixa outras origens livres', function (): void {
    for ($index = 0; $index < 30; $index++) {
        $this->app['session.store']->flush();
        $this->app['session.store']->setId(Str::random(40));
        $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    }

    $this->app['session.store']->flush();
    $this->app['session.store']->setId(Str::random(40));
    $this->post(route('practice.start'), [], ['X-Forwarded-For' => '198.51.100.10'])->assertTooManyRequests();
    $this->assertDatabaseCount('guest_actors', 30);
    $this->assertDatabaseCount('study_sessions', 30);

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $this->assertDatabaseCount('guest_actors', 31);
});

it('limita a conta verificada com uma chave independente de IP e sessão', function (): void {
    $student = User::factory()->create();
    $this->actingAs($student);
    for ($index = 0; $index < 12; $index++) {
        $this->post(route('practice.start'), ['count' => 0])->assertSessionHasErrors('count');
    }

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.20'])->post(route('practice.start'))->assertTooManyRequests();
    $this->assertDatabaseCount('study_sessions', 0);

    $this->actingAs(User::factory()->create())->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $this->assertDatabaseCount('guest_actors', 0);
    $this->assertDatabaseCount('study_sessions', 1);
});

it('limita o total por hora de origens visitantes mesmo reiniciando a janela por minuto', function (): void {
    $this->actingAs(User::factory()->unverified()->create());
    $this->freezeSecond();
    for ($minute = 0; $minute < 4; $minute++) {
        for ($index = 0; $index < 30; $index++) {
            $this->withCookie((string) config('session.cookie'), Str::random(40))
                ->post(route('practice.start'), ['count' => 0])->assertSessionHasErrors('count');
        }
        $this->travel(61)->seconds();
    }

    $this->withCookie((string) config('session.cookie'), Str::random(40))
        ->post(route('practice.start'))->assertTooManyRequests();
    $this->assertDatabaseCount('guest_actors', 0);
    $this->assertDatabaseCount('study_sessions', 0);
});

it('permite escolher entre retomar e encerrar quando o limite de treinos é atingido', function (): void {
    $student = User::factory()->create();
    $this->actingAs($student);
    for ($index = 0; $index < 3; $index++) {
        $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    }
    $first = StudySession::query()->oldest('id')->firstOrFail();
    app(PracticeItem::class)->submit(practiceActor($student), $first->public_id, 1, (string) Str::uuid(), 'unknown', null);
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect(route('practice.index'));
    $this->get(route('practice.index'))->assertOk()->assertSeeText('Continuar treino')
        ->assertSeeTextInOrder(['Encerrar sessão', 'As respostas registradas serão preservadas.', 'Confirmar encerramento']);

    $this->actingAs(User::factory()->create())->post(route('practice.abandon', $first->public_id))->assertNotFound();
    $this->actingAs($student)->post(route('practice.abandon', $first->public_id))->assertRedirect(route('practice.index'));
    $this->assertDatabaseHas('study_sessions', ['id' => $first->id, 'status' => 'abandoned']);
    $this->get(route('practice.show', $first->public_id))->assertOk()->assertSeeText('Treino encerrado')
        ->assertDontSeeText('Treino concluído')->assertDontSeeText('Acertos');
    $this->assertDatabaseCount('attempts', 1);
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $this->assertDatabaseCount('study_sessions', 4);
});

it('atualiza a aba antiga ao encerrar o treino sem registrar outra resposta', function (): void {
    $this->actingAs(User::factory()->create())->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $session = StudySession::query()->sole();
    $tab = Livewire::test(PracticeSession::class, ['publicId' => $session->public_id]);
    $this->post(route('practice.abandon', $session->public_id))->assertRedirect();
    $tab->call('unknown')->assertSeeText('Treino encerrado')->assertDontSeeText('Treino concluído');
    $this->assertDatabaseEmpty('attempts');
    $this->assertDatabaseEmpty('study_intentions');
});

it('sincroniza a intenção ao alcançar a questão avançada em outra aba e preserva o rascunho do mesmo item', function (): void {
    publishCatalogDraft(catalogDraft('Questão adicional de treino'));
    publishCatalogDraft(catalogDraft('Terceira questão de treino'));
    $this->actingAs(User::factory()->create())->post(route('practice.start'), ['count' => 3])->assertRedirect();
    $session = StudySession::query()->sole();
    $items = $session->items()->with('revision.options')->orderBy('position')->get();
    $params = ['publicId' => $session->public_id];
    $tab = Livewire::test(PracticeSession::class, $params)->call('unknown')->call('next');
    $draft = $items[1]->revision->options->first()->public_id;
    $intent = $tab->get('intentId');
    $tab->set('selection', $draft)->set('marked', true)->call('read', 1)->call('read', 2)
        ->assertSet('selection', $draft)->assertSet('marked', true)->assertSet('intentId', $intent);

    Livewire::test(PracticeSession::class, $params)->call('skip')->assertSet('position', 3);
    $tab->call('read', 1)->call('read', 2)->call('read', 3)
        ->assertSet('position', 3)->assertSet('readingPosition', null)
        ->assertSet('selection', null)->assertSet('marked', false)->assertNotSet('intentId', $intent)
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $option = $items[2]->revision->options->first();
    $tab->set('selection', $option->public_id)->call('submit')->assertSeeText('Ver explicação');
    $this->assertDatabaseCount('attempts', 2);
    $this->assertDatabaseHas('attempts', ['session_item_id' => $items[2]->id, 'option_id' => $option->id]);
    $this->assertDatabaseHas('session_items', ['id' => $items[1]->id, 'state' => 'skipped', 'marked' => false]);
});

it('persiste a expiração na leitura e preserva a tentativa ao repetir o acesso', function (): void {
    $this->actingAs(User::factory()->create())->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $session = StudySession::query()->sole();
    $tab = Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])->call('unknown');
    DB::table('study_sessions')->where('id', $session->id)->update(['expires_at' => DB::raw('clock_timestamp()')]);
    $tab->call('explain')->assertSeeText('Treino expirado')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $session->refresh();
    expect($session->status)->toBe('expired')->and($session->finalized_at)->not->toBeNull();
    $this->get(route('practice.show', $session->public_id))->assertSeeText('Treino expirado');
    expect($session->fresh()->finalized_at)->toEqual($session->finalized_at);
    $this->assertDatabaseCount('attempts', 1);
    $this->assertDatabaseCount('study_intentions', 1);
});

it('exige confirmação antes de criar um treino com menos questões que o solicitado', function (): void {
    $filters = ['area' => 'matematica', 'difficulty' => 'easy'];
    $this->post(route('practice.start'), $filters)->assertConflict()
        ->assertSeeText('Você pediu 10 questões.')->assertSeeText('Começar com 1 questão')
        ->assertSee('name="area" type="hidden" value="matematica"', false)
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $this->assertDatabaseCount('guest_actors', 0);
    $this->assertDatabaseCount('study_sessions', 0);

    $this->post(route('practice.start'), $filters + ['count' => 1])->assertRedirect();
    $session = StudySession::query()->sole();
    expect($session->filters)->toMatchArray($filters)->and($session->items()->sole()->revision_id)->toBe($this->visibleRevision->id);
    $this->assertDatabaseCount('guest_actors', 1);
});

it('prioriza questões diferentes no mesmo recorte e avisa quando há repetição', function (bool $signedIn): void {
    if ($signedIn) {
        $this->actingAs(User::factory()->create());
    }

    $newer = catalogDraft('Outra pergunta de treino do mesmo objetivo');
    publishCatalogDraft($newer);
    $filters = ['q' => 'de treino', 'count' => 2];

    $this->post(route('practice.start'), $filters)->assertRedirect();
    $first = StudySession::query()->sole();
    $this->get(route('practice.show', $first->public_id))->assertSeeText($newer->stem_md)->assertDontSeeText('questões que você ainda não viu');
    $this->post(route('practice.abandon', $first->public_id))->assertRedirect();

    $this->post(route('practice.start'), $filters)->assertRedirect();
    $second = StudySession::query()->latest('id')->firstOrFail();
    expect($second->items()->orderBy('position')->pluck('question_id')->all())
        ->toBe([$this->visibleRevision->question_id, $newer->question_id])
        ->and($second->repeated_item_count)->toBe(1);
    $this->get(route('practice.show', $second->public_id))->assertSeeText('As questões que você ainda não viu aparecem primeiro neste treino.');
    $this->post(route('practice.abandon', $second->public_id))->assertRedirect();

    $this->post(route('practice.start'), $filters)->assertRedirect();
    $third = StudySession::query()->latest('id')->firstOrFail();
    $this->get(route('practice.show', $third->public_id))->assertSeeText('Você já viu todas as questões disponíveis para esta seleção.');
    expect($third->repeated_item_count)->toBe(2);

    $this->post(route('practice.start'), ['question' => $newer->question->public_id])->assertRedirect();
    $specific = StudySession::query()->latest('id')->firstOrFail();
    expect($specific->items()->sole()->question_id)->toBe($newer->question_id)
        ->and($specific->repeated_item_count)->toBe(0);
})->with(['conta verificada' => true, 'visitante' => false]);

it('libera a explicação sob demanda depois da tentativa e permite revisá-la no resultado', function (): void {
    $another = catalogDraft('Outra pergunta mais recente no catálogo');
    publishCatalogDraft($another);
    $student = User::factory()->create();
    $this->actingAs($student)->post(route('practice.start'), [
        'question' => $this->visibleRevision->question->public_id,
    ])->assertRedirect();
    $session = StudySession::query()->sole();
    expect($session->items()->sole()->question_id)->toBe($this->visibleRevision->question_id);
    $correct = $this->visibleRevision->options()->where('is_correct', true)->sole();
    $page = $this->get(route('practice.show', $session->public_id))->assertOk()
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')->assertDontSee('MARCADOR_PRIVADO_DIREITOS')
        ->assertDontSeeText('Explicação privada A')->assertSeeText('Pergunta de treino publicada');
    expect($page->baseResponse->headers->hasCacheControlDirective('no-store'))->toBeTrue();

    Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])->call('explain')->assertNotFound();
    Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])->call('explain', 1)->assertNotFound();

    Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->set('selection', $correct->public_id)
        ->call('submit')
        ->assertSee('Resposta correta')->assertSee('Ver explicação')
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')->assertDontSee('Alternativa correta')
        ->call('explain')
        ->assertSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->assertSeeText('Alternativa correta')->assertDontSeeText('Sua resposta')
        ->assertSeeText('Questões de teste')
        ->assertDontSee('MARCADOR_PRIVADO_DIREITOS')
        ->call('saveBookmark')->assertSeeText('Questão salva nos favoritos.')->assertSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->call('hideExplanation')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->call('next')->assertSee('Treino concluído')->assertSee('Correção das questões')
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->call('explain', 1)->assertSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->call('showResults')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')->assertSee('Treino concluído');

    $this->assertDatabaseHas('attempts', ['option_id' => $correct->id, 'outcome' => 'correct']);
    $this->assertDatabaseHas('bookmarks', ['question_id' => $this->visibleRevision->question_id]);
    $this->actingAs(User::factory()->create())->get(route('practice.show', $session->public_id))->assertNotFound();
});

it('distingue a escolha em branco da falta de seleção e conserva as marcações na correção', function (): void {
    publishCatalogDraft(catalogDraft('Outra questão para conferir'));
    $this->actingAs(User::factory()->create())->post(route('practice.start'), ['count' => 2])->assertRedirect();
    $session = StudySession::query()->sole();
    $option = $session->items()->where('position', 2)->sole()->revision->options()->firstOrFail();

    Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])
        ->assertSeeText('Deixar em branco')->assertSeeText('Marcar para conferir neste treino')
        ->set('marked', true)->call('submit')->assertHasErrors('selection')->assertSet('position', 1)
        ->assertSeeText('Selecione uma alternativa, deixe em branco ou use “Não sei”.')
        ->set('selection', '')->call('submit')->assertHasNoErrors()->assertSet('position', 2)
        ->assertSet('marked', false)->assertSet('selection', null)
        ->set('selection', $option->public_id)->set('marked', true)->call('submit')
        ->call('next')->assertSee('Ver correção da questão 1 · Marcada')->assertSee('Ver correção da questão 2 · Marcada')
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');

    $this->assertDatabaseCount('attempts', 1);
    $this->assertDatabaseHas('session_items', ['session_id' => $session->id, 'position' => 1, 'state' => 'skipped', 'marked' => true]);
    $this->assertDatabaseHas('session_items', ['session_id' => $session->id, 'position' => 2, 'state' => 'answered', 'marked' => true]);
});

it('recalcula o placar do treino com os itens válidos e preserva as tentativas', function (): void {
    publishCatalogDraft(catalogDraft('Questão que será anulada'));
    publishCatalogDraft(catalogDraft('Questão que será retirada'));
    $student = User::factory()->create();
    $this->actingAs($student)->post(route('practice.start'), ['count' => 3])->assertRedirect();
    $session = StudySession::query()->sole();
    $items = $session->items()->orderBy('position')->with('revision')->get();
    $correct = $items[0]->revision->options()->where('is_correct', true)->sole();
    $tab = Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])
        ->set('selection', $correct->public_id)->call('submit')->call('next')->call('skip')->call('skip')
        ->assertSeeHtml('1<span> / 3</span>');

    $this->actingAs(catalogActor(UserRole::Admin))->post(route('editorial.annul', $items[1]->revision), ['reason' => 'Teste de anulação.'])->assertRedirect();
    $this->actingAs($student)->get(route('practice.show', $session->public_id))
        ->assertSee('1<span> / 2</span>', false)->assertSeeText('Indisponíveis')->assertSeeText('Em branco');
    $this->actingAs(catalogActor(UserRole::Admin))->post(route('editorial.withdraw', $items[2]->revision), ['reason' => 'Teste de retirada.'])->assertRedirect();
    $this->actingAs($student)->get(route('practice.show', $session->public_id))->assertSee('1<span> / 1</span>', false);
    $this->actingAs(catalogActor(UserRole::Admin))->post(route('editorial.annul', $items[0]->revision), ['reason' => 'Teste de anulação.'])->assertRedirect();
    $this->actingAs($student)->get(route('practice.show', $session->public_id))
        ->assertSeeText('Nota indisponível')->assertDontSeeText('Acertos')->assertDontSeeText('Correção das questões');
    $this->assertDatabaseHas('attempts', ['option_id' => $correct->id, 'outcome' => 'correct']);
    $this->assertDatabaseHas('study_sessions', ['id' => $session->id, 'item_count' => 3, 'status' => 'finalized']);
});

it('retém a autoria do visitante no servidor e não transfere para a conta ao entrar', function (): void {
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $session = StudySession::query()->sole();
    expect($session->user_id)->toBeNull()->and($session->guest_actor_id)->not->toBeNull();
    $this->get(route('practice.show', $session->public_id))->assertOk();

    $this->actingAs(User::factory()->create())->get(route('practice.show', $session->public_id))->assertNotFound();
    $this->assertDatabaseCount('attempts', 0);
});

it('reexecuta a mesma intenção sem duplicar e recusa uma alternativa de outra revisão', function (): void {
    $foreign = catalogDraft('Outra questão publicada para opções');
    publishCatalogDraft($foreign);
    $student = User::factory()->create();
    $this->actingAs($student)->post(route('practice.start', ['count' => 2]), ['count' => 2])->assertRedirect();
    $session = StudySession::query()->sole();
    $first = $session->items()->where('position', 1)->sole()->revision;
    $second = $session->items()->where('position', 2)->sole()->revision;
    $option = $first->options()->firstOrFail();
    $foreignOption = $second->options()->firstOrFail();
    $requestId = (string) Str::uuid();
    $action = app(PracticeItem::class);
    $actor = practiceActor($student);

    expect(fn () => $action->submit($actor, $session->public_id, 1, $requestId, 'selected', $foreignOption->public_id))
        ->toThrow(ValidationException::class);
    $this->assertDatabaseCount('study_intentions', 0);

    $action->submit($actor, $session->public_id, 1, $requestId, 'selected', $option->public_id);
    $action->submit($actor, $session->public_id, 1, $requestId, 'selected', $option->public_id);
    $this->assertDatabaseCount('attempts', 1);
    $this->assertDatabaseCount('study_intentions', 1);
    expect(fn () => $action->submit($actor, $session->public_id, 1, $requestId, 'selected', $option->public_id, true))
        ->toThrow(HttpException::class);
    expect(fn () => $action->submit($actor, $session->public_id, 1, $requestId, 'unknown', null))
        ->toThrow(HttpException::class);

    $action->advance($actor, $session->public_id, 1, (string) Str::uuid());
    $action->advance($actor, $session->public_id, 2, (string) Str::uuid(), true);
    $this->assertDatabaseHas('session_items', ['session_id' => $session->id, 'position' => 2, 'state' => 'skipped']);
    Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])
        ->assertSee('Ver correção da questão 2')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->call('explain', 2)->assertSee('Questão pulada')->assertSee('MARCADOR_PRIVADO_EXPLICACAO');
    $this->get(route('study.report', ['treino', $session->public_id, 2]))
        ->assertOk()->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $this->assertDatabaseCount('attempts', 1);
});

it('reautoriza conteúdo retirado no reenvio e grava a expiração de uma sessão tardia', function (): void {
    $student = User::factory()->create();
    $this->actingAs($student)->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $session = StudySession::query()->sole();
    $actor = practiceActor($student);
    $action = app(PracticeItem::class);
    $id = (string) Str::uuid();
    $action->submit($actor, $session->public_id, 1, $id, 'unknown', null);
    $this->assertDatabaseHas('attempts', ['kind' => 'unknown', 'outcome' => 'incorrect', 'option_id' => null]);
    DB::table('questions')->where('id', $this->visibleRevision->question_id)->update(['visibility' => 'withdrawn']);
    $action->submit($actor, $session->public_id, 1, $id, 'unknown', null);
    $this->get(route('practice.show', $session->public_id))->assertOk()->assertSeeText('Questão indisponível')
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    DB::table('study_sessions')->where('id', $session->id)->update(['expires_at' => now()->subMinute()]);
    $action->advance($actor, $session->public_id, 1, (string) Str::uuid());
    $this->assertDatabaseHas('study_sessions', ['id' => $session->id, 'status' => 'expired']);
    $this->assertDatabaseCount('attempts', 1);
});

it('permite denunciar somente o feedback autorizado e vincula a revisão respondida', function (): void {
    $student = User::factory()->create();
    $old = catalogDraft('Questão mais recente com denúncia no treino');
    publishCatalogDraft($old);
    $this->actingAs($student)->post(route('practice.start'), ['count' => 2])->assertRedirect();
    $session = StudySession::query()->sole();
    $params = ['mode' => 'treino', 'session' => $session->public_id, 'position' => 1];
    $back = route('practice.show', ['session' => $session->public_id, 'questao' => 1]);
    $payload = ['revision' => 1, 'category' => 'error', 'description' => 'Conferir este enunciado.'];

    $this->get(route('study.report', $params))->assertNotFound();

    app(PracticeItem::class)->submit(practiceActor($student), $session->public_id, 1, (string) Str::uuid(), 'unknown', null);
    app(PracticeItem::class)->advance(practiceActor($student), $session->public_id, 1, (string) Str::uuid());
    $later = app(CreateQuestionRevision::class)->handle(catalogActor(UserRole::Author), $old);
    $later->forceFill(['stem_md' => 'Revisão publicada depois da resposta'])->save();
    publishCatalogDraft($later);

    $this->get(route('study.report', $params))->assertOk()->assertSeeText($old->stem_md)
        ->assertDontSeeText($later->stem_md)->assertDontSeeText($old->explanation_md)->assertSee($back);
    $this->post(route('study.report.store', $params), ['revision' => 2] + $payload)->assertConflict();
    $this->post(route('study.report.store', $params), $payload)->assertRedirect($back);
    $this->get($back)->assertOk()->assertDontSeeText($old->explanation_md)->assertSeeText('Ver explicação')
        ->assertSee('data-question-position="1"', false);
    expect($session->fresh()->cursor)->toBe(2);
    $this->assertDatabaseHas('question_reports', ['revision_id' => $old->id, 'reporter_id' => $student->id]);
    $this->actingAs(User::factory()->create())->get(route('study.report', $params))->assertNotFound();
    $this->get($back)->assertNotFound();
});
