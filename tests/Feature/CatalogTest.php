<?php

use App\Actions\Editorial\ManageQuestionReview;
use App\Actions\Editorial\PublishQuestionRevision;
use App\Actions\Editorial\SaveQuestionDraft;
use App\Editorial\EditorialRevision;
use App\Enums\UserRole;
use App\Livewire\PracticeSession;
use App\Models\LearningObjective;
use App\Models\QuestionRevision;
use App\Models\User;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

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

it('mantém a seleção de temas sem trocar um treino indisponível por um PDF', function (): void {
    config(['questions.official_catalog_only' => true]);
    $draft = catalogDraft('Questão criada para o laboratório');
    publishCatalogDraft($draft);

    $this->get(route('study.selection'))->assertOk()->assertSee('id="choice-enem"', false);
    $this->get(route('study.selection', ['objetivo' => 'enem']))
        ->assertOk()->assertSee('id="choice-matematica"', false);
    $this->get(route('study.activity', ['objetivo' => 'enem', 'atividade' => 'matematica']))
        ->assertOk()->assertSeeText('As questões desta atividade estão em preparação para o treino.')
        ->assertDontSeeText('Abrir prova')->assertDontSeeText('Gabarito oficial')
        ->assertDontSeeText('Começar treino');
    $this->get(route('study.activity', [
        'objetivo' => 'entrevista', 'profissao' => 'desenvolvimento-de-software', 'atividade' => 'entrevista-comportamental',
    ]))->assertOk()->assertSeeText('O que você busca na próxima vaga?')->assertDontSeeText('Gabarito oficial');
    $this->get(route('catalog.index'))->assertOk()->assertDontSeeText($draft->stem_md);
    $this->from(route('catalog.index'))->post(route('practice.start'), ['question' => $draft->question->public_id])
        ->assertRedirect(route('catalog.index'))->assertSessionHasErrors('practice');
});

it('ativa uma questão oficial no treino comum sem parecer e limita direitos pendentes ao ambiente local', function (): void {
    config(['questions.official_catalog_only' => true]);
    $draft = catalogDraft('Questão oficial de teste');
    $draft->forceFill(['origin' => 'official_exam', 'license_code' => 'pending'])->save();
    $draft->forceFill(['content_hash' => EditorialRevision::hash($draft->refresh())])->save();
    $args = ['revisions' => [$draft->id], '--actor' => $draft->author_id, '--local' => true];

    $this->artisan('questions:publish', $args)->assertFailed();
    $this->get(route('catalog.index'))->assertDontSeeText($draft->stem_md);

    config(['questions.local_content' => true]);
    $this->artisan('questions:publish', $args)->assertSuccessful();
    $this->artisan('questions:publish', $args)->assertSuccessful();
    expect($draft->fresh()->status)->toBe('published')->and($draft->fresh()->license_code)->toBe('pending');
    expect($draft->question->fresh()->current_revision_id)->toBe($draft->id);
    $this->assertDatabaseCount('revision_reviews', 0);
    expect(DB::table('revision_events')->where('revision_id', $draft->id)->where('kind', 'published')->count())->toBe(1);

    $topic = ['objetivo' => 'enem', 'atividade' => 'matematica'];
    $this->get(route('study.activity', $topic))->assertOk()
        ->assertSeeText('1 questão disponível')->assertSeeText('Começar treino')->assertDontSeeText('Prévia local');
    $this->get(route('catalog.index'))->assertSeeText($draft->stem_md);
    $response = $this->post(route('practice.start'), $topic + ['count' => 1])->assertRedirect();
    $id = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $this->get(route('practice.show', $id))->assertOk()->assertSeeText($draft->stem_md)
        ->assertDontSeeText('MARCADOR_PRIVADO_EXPLICACAO');
    $response = $this->actingAs(User::factory()->create())
        ->post(route('practice.start'), $topic + ['count' => 1])->assertRedirect();
    $id = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));
    $option = $draft->options()->where('is_correct', true)->sole();
    Livewire::test(PracticeSession::class, ['publicId' => $id])
        ->set('selection', $option->public_id)->call('submit')->assertSeeText('Resposta correta')
        ->call('explain')->assertSeeText('MARCADOR_PRIVADO_EXPLICACAO');
    $this->assertDatabaseCount('attempts', 1);

    config(['questions.local_content' => false]);
    $this->get(route('catalog.index'))->assertDontSeeText($draft->stem_md);
    $this->get(route('practice.show', $id))->assertDontSeeText($draft->stem_md)
        ->assertDontSeeText('MARCADOR_PRIVADO_EXPLICACAO');
});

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
    $lastSample = $draft;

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

    $search = ['q' => 'Amostra paginada'] + $filters;
    $lastPage = route('catalog.index', $search + ['page' => 2]);
    $this->get(route('catalog.index', $filters + ['page' => 99] + $search))->assertRedirect($lastPage);
    $this->get($lastPage)->assertOk()->assertSeeText('Página 2 de 2');
    DB::table('questions')->where('id', $lastSample->question_id)->update(['visibility' => 'withdrawn']);
    $this->get($lastPage)->assertRedirect(route('catalog.index', $search));
    $this->get(route('catalog.index', $search))->assertOk()->assertSeeText('20 questões disponíveis')
        ->assertDontSeeText('Nenhuma questão disponível com esses filtros.');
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

it('busca somente no enunciado publicado e aplica a busca ao treino', function (): void {
    $matched = catalogDraft('Um múltiplo de cem');
    publishCatalogDraft($matched);
    publishCatalogDraft(catalogDraft('Outro exercício publicado'));
    catalogDraft('Múltiplo ainda em rascunho');

    $this->get(route('catalog.index', ['q' => 'MÚLTIPLO']))->assertOk()
        ->assertSeeText($matched->stem_md)
        ->assertDontSeeText('Outro exercício publicado')
        ->assertDontSeeText('Múltiplo ainda em rascunho');
    $this->get(route('catalog.index', ['q' => 'MARCADOR_PRIVADO_EXPLICACAO']))->assertOk()
        ->assertSeeText('Nenhuma questão disponível');
    $this->get(route('catalog.index', ['q' => '%']))->assertOk()->assertSeeText('Nenhuma questão disponível');

    $this->post(route('practice.start'), ['q' => 'múltiplo', 'count' => 1])->assertRedirect();
    $this->assertDatabaseHas('session_items', ['revision_id' => $matched->id]);
});
