<?php

use App\Actions\Editorial\ManageQuestionReview;
use App\Actions\Editorial\PublishQuestionRevision;
use App\Actions\Editorial\SaveQuestionDraft;
use App\Enums\UserRole;
use App\Models\LearningObjective;
use App\Models\QuestionRevision;
use App\Models\User;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function catalogActor(UserRole $role): User
{
    return User::query()->where('role', $role->value)->sole();
}

function catalogDraft(string $prompt, string $objective = 'multiplos-de-quatro'): QuestionRevision
{
    return app(SaveQuestionDraft::class)->handle(catalogActor(UserRole::Author), [
        'objective_id' => LearningObjective::query()->where('key', $objective)->sole()->id,
        'difficulty' => 'easy', 'stem' => $prompt, 'explanation' => 'MARCADOR_PRIVADO_EXPLICACAO',
        'options' => [
            ['text' => 'Opção secreta A', 'explanation' => 'Explicação privada A'],
            ['text' => 'Opção secreta B', 'explanation' => 'Explicação privada B'],
        ],
        'correct' => 0, 'reference_title' => 'Referência editorial', 'reference_locator' => 'Derivação autocontida',
        'license_code' => 'CC0-1.0', 'rights_evidence' => 'MARCADOR_PRIVADO_DIREITOS', 'attribution' => 'Questões de teste',
    ]);
}

function publishCatalogDraft(QuestionRevision $draft): void
{
    $reviews = app(ManageQuestionReview::class);
    $reviews->submit(catalogActor(UserRole::Author), $draft, $draft->draft_version);
    $draft->refresh();
    $reviews->decide(catalogActor(UserRole::Reviewer), $draft, [
        'verdict' => 'approved', 'reviewed_hash' => $draft->content_hash,
        'checklist' => array_fill_keys(array_keys(ManageQuestionReview::CHECKLIST), true),
    ]);
    app(PublishQuestionRevision::class)->handle(catalogActor(UserRole::Admin), $draft, $draft->content_hash);
}

beforeEach(fn () => $this->seed(EditorialLaboratorySeeder::class));

it('lista somente revisões correntes elegíveis e não expõe soluções', function (): void {
    $active = catalogDraft('Questão ativa sobre múltiplos');
    publishCatalogDraft($active);
    $restricted = catalogDraft('Questão de acesso restrito');
    publishCatalogDraft($restricted);
    $withdrawn = catalogDraft('Questão com retirada');
    publishCatalogDraft($withdrawn);
    $draft = catalogDraft('Questão de rascunho');
    DB::table('question_revisions')->where('id', $restricted->id)->update(['access' => 'restricted']);
    DB::table('questions')->where('id', $withdrawn->question_id)->update(['visibility' => 'withdrawn']);

    $this->get(route('catalog.index'))
        ->assertOk()->assertSeeText($active->stem_md)
        ->assertDontSeeText($restricted->stem_md)->assertDontSeeText($withdrawn->stem_md)->assertDontSeeText($draft->stem_md)
        ->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')->assertDontSee('MARCADOR_PRIVADO_DIREITOS')
        ->assertDontSeeText('Opção secreta A');
    $this->get(route('catalog.index', ['area' => 'computacao']))->assertOk()->assertSeeText('Nenhuma questão disponível');
    $this->get(route('catalog.report', ['question' => $draft->question->public_id]))->assertNotFound();
});

it('combina filtros, mantém os filtros nas páginas e aceita metadados declarados', function (): void {
    for ($count = 1; $count <= 21; $count++) {
        $draft = catalogDraft('Amostra paginada número '.$count);
        publishCatalogDraft($draft);
    }

    // This fixture verifies the filter against the same metadata shape used by the importer.
    $draft = catalogDraft('Questão com filtros por metadados');
    $draft->forceFill([
        'import_metadata' => (object) [
            'source' => (object) ['organization' => 'Banca Fictícia', 'year' => 2025, 'role' => 'Analista'],
            'objective' => 'Resolver uma questão fictícia.',
            'references' => [(object) ['title' => 'Referência editorial', 'locator' => 'Derivação autocontida']],
            'provenance' => (object) ['created_on' => '2026-12-13', 'notes' => 'Teste'],
        ],
    ])->save();
    publishCatalogDraft($draft);

    $filters = ['area' => 'matematica', 'discipline' => 'aritmetica', 'type' => 'single_choice', 'difficulty' => 'easy'];
    $this->get(route('catalog.index', $filters))
        ->assertOk()->assertSeeText('Página 1 de 2')->assertSee('area=matematica', false)
        ->assertDontSeeText('Amostra paginada número 1.');
    $this->get(route('catalog.index', $filters + ['page' => 2]))->assertOk()->assertSeeText('Amostra paginada número 1');
    $this->get(route('catalog.index', $filters + ['organization' => 'banca fictícia', 'year' => 2025, 'role' => 'Analista']))
        ->assertOk()->assertSeeText($draft->stem_md)->assertDontSeeText('Amostra paginada');
});

it('permite denunciar como visitante com limite e mantém triagem privada', function (): void {
    $revision = catalogDraft('Enunciado que admite denúncia');
    publishCatalogDraft($revision);
    $question = $revision->question->public_id;
    $form = route('catalog.report.store', ['question' => $question]);

    $this->get(route('catalog.report', ['question' => $question]))
        ->assertOk()->assertSeeText('Denunciar questão')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $payload = ['revision' => 1, 'category' => 'ambiguity', 'description' => 'TEXTO_PRIVADO_DA_DENUNCIA'];
    $this->post($form, array_replace($payload, ['revision' => 2]))->assertConflict();
    $this->post($form, $payload)->assertRedirect(route('catalog.index'));
    $this->assertDatabaseHas('question_reports', ['revision_id' => $revision->id, 'reporter_id' => null, 'status' => 'open']);
    $this->get(route('catalog.index'))->assertDontSeeText($payload['description']);
    $this->get(route('editorial.reports'))->assertRedirect(route('login'));

    for ($count = 0; $count < 3; $count++) {
        $this->post($form, $payload)->assertRedirect();
    }
    $this->post($form, $payload)->assertTooManyRequests();

    $this->actingAs(User::factory()->create())->get(route('editorial.reports'))->assertForbidden();
    $reviewer = catalogActor(UserRole::Reviewer);
    $this->actingAs($reviewer)->get(route('editorial.reports'))->assertOk()->assertSeeText($payload['description']);
    $id = DB::table('question_reports')->oldest('id')->value('id');
    $this->post(route('editorial.reports.resolve', $id), ['resolution' => 'Triagem fictícia concluída.'])->assertRedirect();
    $this->assertDatabaseHas('question_reports', ['id' => $id, 'status' => 'resolved', 'resolved_by' => $reviewer->id]);
    $this->post(route('editorial.reports.resolve', $id), ['resolution' => 'Segunda resolução.'])->assertConflict();
});
