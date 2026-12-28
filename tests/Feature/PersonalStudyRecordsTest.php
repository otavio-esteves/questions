<?php

use App\Actions\Editorial\CreateQuestionRevision;
use App\Actions\Editorial\RestrictQuestionRevision;
use App\Actions\Practice\PracticeItem;
use App\Enums\UserRole;
use App\Models\StudySession;
use App\Models\User;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $draft = catalogDraft('Enunciado pessoal de teste');
    publishCatalogDraft($draft);
    $this->revision = $draft->fresh();
    $this->student = User::factory()->create();
    $this->actor = practiceActor($this->student);
});

it('preserva o período inválido e associa a mensagem ao campo final em :page', function (string $page): void {
    $url = route($page);
    $dates = ['from' => '2026-12-21', 'through' => '2026-12-20'];
    $this->actingAs($this->student)->from($url)->get(route($page, $dates))->assertRedirect($url)->assertSessionHasErrors('through');
    $this->withCookie(config('session.cookie'), session()->getId())->get($url)
        ->assertOk()->assertSee('value="2026-12-21"', false)->assertSee('value="2026-12-20"', false)
        ->assertSee('aria-describedby="through-error"', false)->assertSeeText('A data final deve ser igual ou posterior à data inicial.');
    $this->get(route($page, ['through' => '2026-12-21'] + $dates))->assertOk()->assertDontSee('through-error');
})->with(['study.history', 'study.performance']);

it('mostra histórico e favoritos do dono e oculta conteúdo retirado', function (): void {
    $action = app(PracticeItem::class);
    $this->actingAs($this->student)->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $session = StudySession::query()->latest('id')->firstOrFail();
    $action->submit($this->actor, $session->public_id, 1, (string) Str::uuid(), 'unknown', null);

    $id = $this->revision->question->public_id;
    $this->post(route('study.bookmarks.store', $id))->assertRedirect();
    $this->post(route('study.bookmarks.store', $id))->assertRedirect();
    $this->assertDatabaseCount('bookmarks', 1);
    $this->get(route('study.bookmarks'))->assertOk()->assertSeeText('Enunciado pessoal de teste');
    $this->get(route('study.history', ['outcome' => 'incorrect']))->assertOk()->assertSeeText('Enunciado pessoal de teste')
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $this->get(route('study.history', ['outcome' => 'unknown']))->assertOk()->assertSeeText('Enunciado pessoal de teste');
    $this->get(route('study.history', ['outcome' => 'selected_incorrect']))->assertOk()->assertDontSeeText('Enunciado pessoal de teste');
    $this->get(route('study.history', ['from' => '2000-01-01', 'through' => '2000-12-31']))->assertOk()->assertDontSeeText('Enunciado pessoal de teste');
    $this->get(route('study.history', ['outcome' => 'correct']))->assertOk()->assertDontSeeText('Enunciado pessoal de teste');

    $this->actingAs(User::factory()->create())->get(route('study.history'))->assertDontSeeText('Enunciado pessoal de teste');
    $this->get(route('study.bookmarks'))->assertDontSeeText('Enunciado pessoal de teste');
    DB::table('questions')->where('id', $this->revision->question_id)->update(['visibility' => 'withdrawn']);

    $this->actingAs($this->student)->get(route('study.history'))->assertOk()->assertSeeText('Questão indisponível')
        ->assertDontSeeText('Enunciado pessoal de teste');
    $this->get(route('study.bookmarks'))->assertOk()->assertSeeText('Questão indisponível')
        ->assertDontSeeText('Enunciado pessoal de teste');
    $this->delete(route('study.bookmarks.destroy', $id))->assertRedirect(route('study.bookmarks'));
    $this->assertDatabaseCount('bookmarks', 0);
});

it('oferece treino somente quando a revisão atual está elegível nas três telas pessoais', function (): void {
    $question = $this->revision->question;
    $this->actingAs($this->student)->post(route('practice.start'), ['question' => $question->public_id])->assertRedirect();
    $session = StudySession::query()->sole();
    app(PracticeItem::class)->submit($this->actor, $session->public_id, 1, (string) Str::uuid(), 'unknown', null);
    $this->post(route('study.bookmarks.store', $question->public_id))->assertRedirect();
    $practice = 'action="'.route('practice.start').'"';
    $pages = ['study.history', 'study.bookmarks', 'study.errors'];

    config(['questions.official_catalog_only' => true]);
    foreach ($pages as $page) {
        $this->get(route($page))->assertOk()->assertSeeText($this->revision->stem_md)->assertDontSee($practice, false);
    }
    $this->post(route('practice.start'), ['question' => $question->public_id])->assertSessionHasErrors('practice');
    $this->assertDatabaseCount('study_sessions', 1);

    config(['questions.local_content' => true]);
    $new = app(CreateQuestionRevision::class)->handle(catalogActor(UserRole::Author), $this->revision);
    $new->forceFill(['change_kind' => 'editorial', 'explanation_md' => 'Explicação revisada.'])->save();
    publishCatalogDraft($new);
    foreach ($pages as $page) {
        $this->get(route($page))->assertOk()->assertSee($practice, false);
    }
    $this->post(route('practice.start'), ['question' => $question->public_id])->assertRedirect();
    expect(StudySession::query()->latest('id')->firstOrFail()->items()->sole()->revision_id)->toBe($new->id);

    app(RestrictQuestionRevision::class)->handle(catalogActor(UserRole::Admin), $new->refresh(), 'Anulação de teste', false);
    foreach ($pages as $page) {
        $this->get(route($page))->assertOk()->assertDontSee($practice, false);
    }
    $this->get(route('study.history'))->assertSeeText($this->revision->stem_md);
    $this->get(route('study.errors'))->assertSeeText($this->revision->stem_md);
    $this->delete(route('study.bookmarks.destroy', $question->public_id))->assertRedirect(route('study.bookmarks'));
    $this->assertDatabaseCount('bookmarks', 0);
});

it('conta erros da geração corrente, registra resolução manual e reabre após novo erro', function (): void {
    $action = app(PracticeItem::class);
    $correct = $this->revision->options()->where('is_correct', true)->sole()->public_id;
    $answer = function (bool $withCorrect) use ($action, $correct): void {
        $this->actingAs($this->student)->post(route('practice.start'), ['count' => 1])->assertRedirect();
        $session = StudySession::query()->latest('id')->firstOrFail();
        $action->submit($this->actor, $session->public_id, 1, (string) Str::uuid(), $withCorrect ? 'selected' : 'unknown', $withCorrect ? $correct : null);
        $action->advance($this->actor, $session->public_id, 1, (string) Str::uuid());
    };

    $answer(false);
    $id = $this->revision->question->public_id;
    $this->get(route('study.errors'))->assertOk()->assertSeeText('1 erro registrado')->assertSeeText('A revisar');
    $this->post(route('study.errors.resolve', $id))->assertRedirect(route('study.errors'));
    $this->post(route('study.errors.resolve', $id))->assertRedirect(route('study.errors'));
    $this->assertDatabaseCount('error_actions', 1);
    $this->get(route('study.errors'))->assertOk()->assertSeeText('Resolvida');
    $answer(false);
    $this->get(route('study.errors'))->assertOk()->assertSeeText('2 erros registrados')->assertSeeText('A revisar');
    $answer(true);
    $this->get(route('study.errors'))->assertOk()->assertSeeText('2 erros registrados')->assertSeeText('Resolvida');

    $this->actingAs(User::factory()->create())->post(route('study.errors.resolve', $id))->assertNotFound();
    $this->get(route('study.errors'))->assertOk()->assertDontSeeText('Enunciado pessoal de teste');
    $this->assertDatabaseCount('attempts', 3);
});

it('protege páginas de dados pessoais para quem ainda não confirmou a conta', function (): void {
    $this->get(route('study.history'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->unverified()->create())->get(route('study.errors'))->assertRedirect(route('verification.notice'));
});
