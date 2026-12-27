<?php

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Editorial\ManageQuestionReview;
use App\Actions\Editorial\PublishQuestionRevision;
use App\Actions\Editorial\SaveQuestionDraft;
use App\Editorial\EditorialRevision;
use App\Enums\UserRole;
use App\Livewire\ExamRoom;
use App\Livewire\PracticeSession;
use App\Models\LearningObjective;
use App\Models\QuestionRevision;
use App\Models\StudySession;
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

function catalogOfficialDraft(string $prompt, string $exam): QuestionRevision
{
    $draft = catalogDraft($prompt);
    $draft->forceFill(['origin' => 'official_exam', 'import_metadata' => (object) [
        'objective' => 'Exercitar divisibilidade.',
        'source' => (object) ['kind' => 'official_exam', 'exam' => $exam],
        'references' => [(object) ['title' => $draft->reference_title, 'locator' => $draft->reference_locator]],
        'provenance' => (object) ['created_on' => '2026-12-14', 'notes' => 'Fixture'],
    ]])->save();
    $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();

    return $draft;
}

beforeEach(fn () => $this->seed(EditorialLaboratorySeeder::class));

it('usa a ordem do segundo caderno sem duplicar as questões ou aceitar tipos de outra prova', function (): void {
    $edition = ListEligibleQuestions::MOTORISTA;
    foreach ([1, 4, 15] as $number) {
        $draft = catalogOfficialDraft('Item fictício '.$number, $edition);
        $source = $draft->import_metadata;
        $source->source->number = (string) $number;
        $source->source->locator = "Tipo 1 · Questão $number";
        $draft->forceFill(['import_metadata' => $source, 'reference_locator' => $source->source->locator]);
        $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
        publishCatalogDraft($draft);
    }

    $this->actingAs(User::factory()->create());
    $filters = ['exam' => $edition, 'paper_type' => 2];
    $catalog = $this->get(route('catalog.index', $filters))->assertOk()->assertSeeText('Caderno · Tipo 2')
        ->assertSeeInOrder(['Item fictício 15', 'Item fictício 4', 'Item fictício 1']);
    $search = explode('</form>', explode('<form class="catalog-filters"', $catalog->getContent())[1])[0];
    expect($search)->toContain('name="paper_type" value="2"', 'data-edition="'.$edition.'"');
    $this->get(route('catalog.index', $filters + ['q' => 'Item']))->assertOk()
        ->assertSeeInOrder(['Item fictício 15', 'Item fictício 4', 'Item fictício 1']);
    $numbered = $this->get(route('catalog.index', $filters + ['number' => 1]))->assertOk()
        ->assertSeeText('Questão 1 · Tipo 1, questão 15')->assertSeeText('Item fictício 15')->assertDontSeeText('Item fictício 4');
    $search = explode('</form>', explode('<form class="catalog-filters"', $numbered->getContent())[1])[0];
    expect($search)->toContain('name="number" value="1" data-edition="'.$edition.'"');
    $this->get(route('catalog.index', ['exam' => $edition, 'number' => 1]))->assertOk()
        ->assertSeeText('Item fictício 1')->assertDontSeeText('Item fictício 15')->assertSeeText('Caderno tipo 2');
    $this->get(route('catalog.index', ['number' => 1]))->assertSessionHasErrors('number');
    $this->get(route('exam.index', $filters))->assertOk()->assertSeeText('Caderno tipo 2');
    $this->post(route('exam.start'), $filters + ['count' => 3])->assertRedirect();
    $items = StudySession::query()->sole()->items()->with('revision')->orderBy('position')->get();
    expect($items->pluck('revision.stem_md')->all())->toBe(['Item fictício 15', 'Item fictício 4', 'Item fictício 1']);
    Livewire::test(ExamRoom::class, ['publicId' => StudySession::query()->sole()->public_id])
        ->assertSeeText('Caderno tipo 2 · Questão 1')->assertSeeText('Tipo 1 · Questão 15')
        ->call('finish')->call('finish')->call('seeCorrection', 1)
        ->assertSeeText('Caderno tipo 2 · Questão 1')->assertSeeText('Tipo 1 · Questão 15');
    $this->post(route('exam.start'), ['exam' => 'Outra prova'] + $filters)->assertSessionHasErrors('paper_type');
    $this->post(route('exam.start'), ['paper_type' => 3] + $filters)->assertSessionHasErrors('paper_type');
    $this->assertDatabaseCount('questions', 3);
    $this->assertDatabaseCount('study_sessions', 1);

    $this->post(route('practice.start'), $filters + ['number' => 1, 'count' => 1])->assertRedirect();
    $practice = StudySession::query()->where('mode', 'practice')->sole();
    $url = route('practice.show', $practice->public_id);
    $this->get($url)->assertSeeText('Caderno tipo 2 · Questão 1')->assertSeeText('Tipo 1 · Questão 15');
    Livewire::test(PracticeSession::class, ['publicId' => $practice->public_id])
        ->call('skip')->call('explain', 1)->assertSeeText('Caderno tipo 2 · Questão 1')->assertSeeText('Tipo 1 · Questão 15');
    $this->get($url.'?questao=1')->assertSeeText('Caderno tipo 2 · Questão 1')->assertSeeText('Tipo 1 · Questão 15');

    $this->post(route('practice.start'), $filters + ['q' => 'Item fictício 4', 'count' => 1])->assertRedirect();
    $filtered = StudySession::query()->where('mode', 'practice')->latest('id')->firstOrFail();
    $this->get(route('practice.show', $filtered->public_id))->assertSeeText('Caderno tipo 2 · Questão 2')
        ->assertSeeText('Tipo 1 · Questão 4')->assertDontSeeText('Caderno tipo 2 · Questão 1');
    $this->get(route('practice.index'))->assertSeeText('Caderno tipo 2 · Questão 2');
});

it('retorna à edição selecionada e distingue as questões avulsas na retomada', function (): void {
    $this->actingAs(User::factory()->create());
    $filters = ['exam' => 'ENEM 2023', 'exam_day' => 2];
    $old = ['objetivo' => 'enem', 'atividade' => 'enem-2024'];
    foreach ([91, 117] as $number) {
        $draft = catalogOfficialDraft('Questão de teste '.$number, $filters['exam']);
        $metadata = $draft->import_metadata;
        $metadata->source->number = (string) $number;
        $draft->forceFill(['import_metadata' => $metadata, 'content_hash' => EditorialRevision::hash($draft)])->save();
        publishCatalogDraft($draft);
        $selection = $filters + ['number' => $number];
        $this->get(route('catalog.index', $selection + $old))->assertOk()
            ->assertViewHas('back', route('paper.edition', $selection))->assertViewHas('context', []);
        $this->post(route('practice.start'), $selection + ['catalog_page' => 1, 'question' => $draft->question->public_id])->assertRedirect();
    }
    $this->get(route('study.selection'))->assertSeeText('ENEM 2023 · 2º dia · Questão 91')
        ->assertSeeText('ENEM 2023 · 2º dia · Questão 117');
    $this->get(route('catalog.index', $filters + ['q' => 'Questão', 'number' => 117, 'type' => 'single_choice']))
        ->assertSeeText('Questão de teste 117')->assertDontSeeText('Questão de teste 91');
});

it('pesquisa o texto visível do Markdown sem indexar destinos, atributos ou referências', function (): void {
    $draft = catalogDraft('Qual é a **força** de [atrito](https://example.test/oculto) no plano? <span title="privado">Texto</span>');
    publishCatalogDraft($draft);
    $this->get(route('catalog.index', ['q' => 'força de atrito']))->assertSeeText('Qual é a força de atrito no plano? Texto');
    foreach (['oculto', 'privado', 'https://example.test'] as $term) {
        $this->get(route('catalog.index', ['q' => $term]))->assertSeeText('Nenhuma questão disponível');
    }
});

it('mantém a seleção de temas sem trocar um treino indisponível por um PDF', function (): void {
    config(['questions.official_catalog_only' => true]);
    $draft = catalogDraft('Questão criada para o laboratório');
    publishCatalogDraft($draft);

    $this->get(route('study.selection'))->assertOk()->assertSee('id="choice-enem"', false);
    $this->get(route('study.selection', ['objetivo' => 'concurso-y']))->assertOk()
        ->assertSee('id="choice-resolucao-de-problemas" class="choice choice-unavailable"', false)
        ->assertDontSeeText('Em preparação');
    $this->get(route('study.selection', ['objetivo' => 'entrevista', 'profissao' => 'desenvolvimento-de-software']))
        ->assertOk()->assertSeeText('Fontes públicas');
    $this->get(route('study.selection', ['objetivo' => 'enem']))
        ->assertOk()->assertSee('id="choice-matematica"', false);
    $this->get(route('study.activity', ['objetivo' => 'enem', 'atividade' => 'matematica']))
        ->assertOk()->assertSeeText('As questões desta atividade estão em preparação para o treino.')
        ->assertDontSeeText('Abrir prova')->assertDontSeeText('Gabarito oficial')
        ->assertDontSeeText('Treinar 1 questão');
    $this->get(route('study.activity', [
        'objetivo' => 'entrevista', 'profissao' => 'desenvolvimento-de-software', 'atividade' => 'entrevista-comportamental',
    ]))->assertOk()->assertSeeText('O que você busca na próxima vaga?')->assertDontSeeText('Gabarito oficial');
    $this->get(route('catalog.index'))->assertOk()->assertDontSeeText($draft->stem_md);
    $this->from(route('catalog.index'))->post(route('practice.start'), ['question' => $draft->question->public_id])
        ->assertRedirect(route('catalog.index'))->assertSessionHasErrors('practice');
});

it('inclui questões originais no treino quando o acervo local está habilitado', function (): void {
    config(['questions.official_catalog_only' => true]);
    $draft = catalogDraft('Situação original para entrevista de teste');
    publishCatalogDraft($draft);
    $catalog = route('catalog.index');
    $payload = ['question' => $draft->question->public_id];

    $this->get($catalog)->assertOk()->assertDontSeeText($draft->stem_md);
    config(['questions.local_content' => true]);
    $this->get($catalog)->assertOk()->assertSeeText($draft->stem_md)->assertDontSeeText('MARCADOR_PRIVADO_EXPLICACAO');
    $this->from($catalog)->post(route('practice.start'), $payload)->assertRedirect()->assertSessionHasNoErrors();

    config(['questions.local_content' => false]);
    $this->from($catalog)->post(route('practice.start'), $payload)->assertRedirect($catalog)->assertSessionHasErrors('practice');
});

it('permite ao visitante da prévia responder e conferir a alternativa correta no Questions', function (): void {
    config(['questions.public_preview' => true]);
    $edition = 'Prova de teste';
    $draft = catalogOfficialDraft('Enunciado da prova de teste', $edition);
    publishCatalogDraft($draft);
    $this->get(route('paper.index'))->assertOk()->assertSee(route('paper.edition', ['exam' => $edition]))
        ->assertDontSeeText('Montar simulado');
    $this->get(route('paper.edition', ['exam' => $edition]))->assertOk()->assertSeeText('Ver questões')->assertDontSeeText('Montar simulado');
    $this->get(route('catalog.index'))->assertOk()->assertSeeText($draft->stem_md)->assertSeeText('Praticar esta questão');
    $this->post(route('practice.start'), ['question' => $draft->question->public_id])->assertRedirect();
    $session = StudySession::query()->sole();
    $wrong = $draft->options()->where('is_correct', false)->sole();
    $page = $this->get(route('practice.show', $session->public_id))->assertOk()
        ->assertSeeText($draft->stem_md)->assertSeeText('Opção secreta A')->assertSeeText('Opção secreta B')
        ->assertDontSeeText('Alternativa correta')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    preg_match('/wire:snapshot="([^"]+)"/', $page->getContent(), $matches);
    $snapshot = html_entity_decode($matches[1]);
    $call = function (string $method, array $updates = []) use (&$snapshot): string {
        $result = $this->postJson(app('livewire')->getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => $updates,
            'calls' => [['path' => '', 'method' => $method, 'params' => []]],
        ]]], ['X-Livewire' => 'true'])->assertOk();
        $snapshot = $result->json('components.0.snapshot');

        return $result->json('components.0.effects.html');
    };
    expect($call('submit', ['selection' => $wrong->public_id]))->toContain('Resposta incorreta');
    expect($call('explain'))->toContain('Alternativa correta', 'MARCADOR_PRIVADO_EXPLICACAO');
    $this->assertDatabaseCount('attempts', 1);
});

it('lista em provas somente edições com questões disponíveis e abre os fluxos internos', function (): void {
    $edition = 'Prova objetiva de teste';
    publishCatalogDraft(catalogOfficialDraft('Enunciado disponível no Questions', $edition));
    publishCatalogDraft(catalogOfficialDraft('Outro enunciado da mesma edição', $edition));
    catalogOfficialDraft('Questão em preparação', 'Edição sem questões disponíveis');

    $this->get(route('study.selection'))->assertOk()->assertSee(route('paper.index'));
    $this->get(route('paper.index'))->assertOk()->assertSeeText($edition)->assertSeeText('2 questões no banco')
        ->assertSee(route('paper.edition', ['exam' => $edition]))
        ->assertDontSeeText('Edição sem questões disponíveis')->assertDontSee('.pdf');
    $this->get(route('paper.edition', ['exam' => $edition]))->assertOk()
        ->assertSeeText('Treinar 2 questões')->assertSeeText('Montar simulado')->assertSeeText('Ver questões');
    $this->get('/provas/exemplo/tipo-1')->assertStatus(303)->assertRedirect(route('paper.index'));

    $this->actingAs(User::factory()->create())->get(route('exam.index', ['exam' => $edition]))
        ->assertOk()->assertViewHas('available', 2)->assertViewHas('defaultCount', 2);
    $this->post(route('exam.start'), ['exam' => $edition, 'count' => 2])->assertRedirect();
    $this->assertDatabaseHas('study_sessions', ['mode' => 'exam', 'item_count' => 2]);
});

it('oferece os mesmos padrões de simulado por edição e por trilha', function (): void {
    $this->actingAs(User::factory()->create());
    foreach (range(44, 47) as $number) {
        $edition = $number.'º Exame de Ordem Unificado';
        publishCatalogDraft(catalogOfficialDraft('Questão da edição '.$number, $edition));
        $this->get(route('paper.index'))->assertSee(route('paper.edition', ['exam' => $edition]));
        $this->get(route('study.selection', ['objetivo' => 'oab']))->assertSeeText($number.'º Exame de Ordem');
        $this->get(route('study.activity', ['objetivo' => 'oab', 'atividade' => $number.'-exame']))
            ->assertOk()->assertSeeText('1 questão disponível');
        $this->get(route('exam.index', ['exam' => $edition]))->assertOk()
            ->assertViewHas('defaultDuration', 300)->assertViewHas('defaultCount', 1);
        $this->get(route('exam.index', ['objetivo' => 'oab', 'atividade' => $number.'-exame']))->assertOk()
            ->assertViewHas('defaultDuration', 300)->assertViewHas('defaultCount', 1);
    }

    $bank = ListEligibleQuestions::CNH_BANK;
    foreach (range(1, 31) as $number) {
        publishCatalogDraft(catalogOfficialDraft('Questão teórica '.$number, $bank));
    }
    foreach ([['exam' => $bank], ['objetivo' => 'cnh', 'atividade' => 'prova-teorica']] as $filters) {
        $this->get(route('exam.index', $filters))->assertOk()->assertViewHas('available', 31)
            ->assertViewHas('defaultCount', 30)->assertViewHas('defaultDuration', 60)
            ->assertSeeText('Sem cronômetro')->assertSeeText('Correção no final');
    }
    $this->post(route('exam.start'), ['exam' => $bank, 'count' => 2])->assertRedirect();
    $this->assertDatabaseHas('study_sessions', ['item_count' => 2, 'expires_at' => null]);
});

it('ativa uma questão oficial no treino comum sem parecer e limita direitos pendentes ao ambiente local', function (): void {
    config(['questions.official_catalog_only' => true]);
    $draft = catalogOfficialDraft('Questão oficial de teste', 'ENEM 2024');
    $draft->forceFill(['license_code' => 'pending'])->save();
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
        ->assertSeeText('1 questão disponível')->assertSeeText('Treinar 1 questão')->assertDontSeeText('Prévia local');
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
    $this->get(route('study.performance'))->assertOk()->assertSeeText('1 de 1 respostas corretas');

    config(['questions.local_content' => false]);
    $this->get(route('study.performance'))->assertOk()->assertSeeText('Sem dados neste período.')
        ->assertDontSeeText('1 de 1 respostas corretas');
    $this->get(route('catalog.index'))->assertDontSeeText($draft->stem_md);
    $this->get(route('practice.show', $id))->assertDontSeeText($draft->stem_md)
        ->assertDontSeeText('MARCADOR_PRIVADO_EXPLICACAO');
});

it('mantém a trilha da CNH ligada ao assunto do catálogo e os concursos nos endereços antigos', function (): void {
    $topic = LearningObjective::query()->where('key', 'multiplos-de-quatro')->sole()->topic;
    $topic->forceFill(['slug' => 'na-direcao-da-seguranca', 'label' => 'Na direção da segurança'])->save();
    publishCatalogDraft(catalogOfficialDraft('Questão de segurança', ListEligibleQuestions::CNH_BANK));
    $other = catalogOfficialDraft('Questão de concurso', ListEligibleQuestions::MOTORISTA);
    $taxonomy = $other->taxonomy_snapshot;
    $taxonomy['topic'] = ['key' => 'outro-assunto', 'label' => 'Outro assunto'];
    $other->forceFill(['taxonomy_snapshot' => $taxonomy, 'content_hash' => EditorialRevision::hash($other)])->save();
    publishCatalogDraft($other);
    $this->get(route('study.selection', ['objetivo' => 'cnh']))->assertOk()
        ->assertDontSeeText('Motorista II')->assertSeeText('Prova teórica da CNH')
        ->assertSeeTextInOrder(['Na direção da segurança', '1 questão disponível']);
    $this->get(route('study.selection', ['objetivo' => 'concurso-x']))->assertOk()->assertSeeText('Motorista II');
    $this->get(route('study.activity', ['objetivo' => 'cnh', 'atividade' => 'motorista']))->assertOk()->assertSeeText('Motorista II');
    $this->get(route('study.activity', ['objetivo' => 'cnh', 'atividade' => 'direcao-segura']))->assertOk()
        ->assertViewHas('filters', ['topic' => 'na-direcao-da-seguranca'])->assertViewHas('count', 1);
});

it('mantém o recorte do ENEM por área na trilha, no catálogo, no treino e no simulado', function (): void {
    config(['questions.official_catalog_only' => true]);
    $other = catalogOfficialDraft('Questão de outro concurso na mesma área', 'Concurso fictício 2024');
    publishCatalogDraft($other);
    $path = ['objetivo' => 'enem', 'atividade' => 'matematica'];
    $this->get(route('study.activity', $path))->assertOk()->assertDontSeeText('Treinar 1 questão');

    $enem = catalogOfficialDraft('Questão fictícia da edição ENEM', 'ENEM 2024');
    publishCatalogDraft($enem);
    $catalog = route('catalog.index', ['area' => 'matematica', 'exam_series' => 'enem']);
    $this->get(route('study.activity', $path))->assertOk()->assertSeeText('1 questão disponível')->assertSee($catalog);
    $this->get($catalog)->assertOk()->assertSeeText($enem->stem_md)->assertDontSeeText($other->stem_md)
        ->assertSeeText('1 questão disponível')->assertSee('value="ENEM 2024"', false)
        ->assertDontSee('value="Concurso fictício 2024"', false);
    $this->get(route('catalog.index', ['area' => 'matematica']))->assertOk()
        ->assertSee('value="Concurso fictício 2024"', false);

    $this->actingAs(User::factory()->create())->post(route('practice.start'), $path + ['count' => 1])->assertRedirect();
    $this->post(route('exam.start'), $path + ['count' => 1])->assertRedirect();
    expect(DB::table('session_items')->orderBy('id')->pluck('revision_id')->all())->toBe([$enem->id, $enem->id]);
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
        ->assertSeeText('Questões de teste')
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
