<?php

use App\Actions\Practice\PracticeItem;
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
