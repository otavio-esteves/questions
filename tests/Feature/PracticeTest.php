<?php

use App\Actions\Practice\PracticeItem;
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
    $this->get(route('practice.index'))->assertOk()->assertSeeText('Retomar sessão')->assertSeeText('Encerrar sessão');

    $this->actingAs(User::factory()->create())->post(route('practice.abandon', $first->public_id))->assertNotFound();
    $this->actingAs($student)->post(route('practice.abandon', $first->public_id))->assertRedirect(route('practice.index'));
    $this->assertDatabaseHas('study_sessions', ['id' => $first->id, 'status' => 'abandoned']);
    $this->assertDatabaseCount('attempts', 1);
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $this->assertDatabaseCount('study_sessions', 4);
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

it('usa o PostgreSQL e o Livewire para liberar a explicação apenas após confirmar', function (): void {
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

    Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->set('selection', $correct->public_id)
        ->call('submit')
        ->assertSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->assertDontSee('MARCADOR_PRIVADO_DIREITOS')
        ->call('next')->assertSee('Treino concluído');

    $this->assertDatabaseHas('attempts', ['option_id' => $correct->id, 'outcome' => 'correct']);
    $this->actingAs(User::factory()->create())->get(route('practice.show', $session->public_id))->assertNotFound();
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
    expect(fn () => $action->submit($actor, $session->public_id, 1, $requestId, 'unknown', null))
        ->toThrow(HttpException::class);

    $action->advance($actor, $session->public_id, 1, (string) Str::uuid());
    $action->advance($actor, $session->public_id, 2, (string) Str::uuid(), true);
    $this->assertDatabaseHas('session_items', ['session_id' => $session->id, 'position' => 2, 'state' => 'skipped']);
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
