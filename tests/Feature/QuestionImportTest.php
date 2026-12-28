<?php

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Editorial\ManageQuestionReview;
use App\Actions\Editorial\StoreEditorialMedia;
use App\Actions\Exam\ExamSession;
use App\Actions\Review\ReviewAgenda;
use App\Enums\UserRole;
use App\Livewire\PracticeSession;
use App\Models\QuestionRevision;
use App\Models\StudySession;
use App\Models\User;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function importExample(string $file = 'busca-binaria'): object
{
    return json_decode((string) file_get_contents(base_path("content/examples/{$file}.json")), flags: JSON_THROW_ON_ERROR);
}

function importWithFile(array|object|string $document, Closure $callback): mixed
{
    $path = tempnam(sys_get_temp_dir(), 'questions-import-');
    file_put_contents($path, is_string($document) ? $document : json_encode($document, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));

    try {
        return $callback($path);
    } finally {
        unlink($path);
    }
}

beforeEach(function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $this->administrator = User::query()->where('role', UserRole::Admin->value)->sole();
});

it('valida sem gravação, importa os dois formatos e repete sem duplicar', function (): void {
    $path = base_path('content/examples/lote.json');
    $actor = $this->administrator->id;

    $this->artisan('questions:import', ['path' => $path, '--actor' => $actor, '--dry-run' => true])
        ->expectsOutputToContain('criaria_rascunho')->assertSuccessful();
    $this->assertDatabaseCount('questions', 0);
    $this->assertDatabaseCount('import_records', 0);

    $this->artisan('questions:import', ['path' => $path, '--actor' => $actor])
        ->expectsOutputToContain('rascunho_criado')->assertSuccessful();
    $this->assertDatabaseCount('questions', 2);
    $this->assertDatabaseCount('import_records', 2);
    $this->assertDatabaseCount('revision_reviews', 0);
    $this->assertDatabaseHas('question_revisions', ['status' => 'draft', 'type' => 'true_false', 'license_code' => 'pending']);
    $this->assertDatabaseHas('questions', ['current_revision_id' => null]);
    $this->assertDatabaseHas('options', ['truth_value' => true]);

    $this->artisan('questions:import', ['path' => $path, '--actor' => $actor])
        ->expectsOutputToContain('sem_mudanca')->assertSuccessful();
    $this->assertDatabaseCount('question_revisions', 2);
    $this->assertDatabaseCount('revision_events', 2);
    $this->actingAs($this->administrator)->get(route('editorial.index'))->assertOk()->assertSee('Rascunho');
});

it('publica direto na importação sem criar parecer e rejeita licença pendente para o catálogo externo', function (): void {
    $question = importExample();
    $actor = $this->administrator->id;
    $arguments = ['--actor' => $actor, '--publish' => true];
    importWithFile($question, function (string $path) use ($arguments): void {
        $this->artisan('questions:import', ['path' => $path] + $arguments)
            ->expectsOutputToContain('direitos_pendentes')->assertFailed();
    });
    $this->assertDatabaseEmpty('question_revisions');

    $question->rights->license = 'CC0-1.0';
    importWithFile($question, function (string $path) use ($arguments): void {
        $this->artisan('questions:import', ['path' => $path, '--dry-run' => true] + $arguments)
            ->expectsOutputToContain('publicaria')->assertSuccessful();
        $this->assertDatabaseEmpty('question_revisions');
        $this->artisan('questions:import', ['path' => $path] + $arguments)
            ->expectsOutputToContain('publicada')->assertSuccessful();
        $this->artisan('questions:import', ['path' => $path] + $arguments)
            ->expectsOutputToContain('sem_mudanca')->assertSuccessful();
    });
    $revision = QuestionRevision::query()->sole();
    expect($revision->status)->toBe('published')->and($revision->question->current_revision_id)->toBe($revision->id);
    $this->assertDatabaseEmpty('revision_reviews');
    $this->assertDatabaseCount('revision_events', 2);
});

it('limita a inclusão direta da prévia ao acervo autorizado pelo mantenedor', function (): void {
    $question = importExample();
    $question->source = (object) [
        'kind' => 'official_exam', 'organizer' => 'Banca fictícia', 'exam' => 'Prova de teste',
        'year' => 2025, 'number' => '1', 'locator' => 'Questão 1',
        'source_url' => 'https://example.test/prova', 'official_key_url' => 'https://example.test/gabarito',
    ];
    $question->rights->license = 'permission-specific';
    $question->rights->evidence = 'Autorização de teste';
    $args = ['--actor' => $this->administrator->id, '--publish' => true];
    config(['questions.public_preview' => true, 'questions.preview_papers' => true,
        'questions.preview_authorization' => 'Outro lote']);
    try {
        $this->app->instance('env', 'preview');
        importWithFile($question, function (string $path) use ($args): void {
            $this->artisan('questions:import', ['path' => $path] + $args)->assertFailed();
            config(['questions.preview_authorization' => 'Autorização de teste']);
            $this->app->instance('env', 'production');
            $this->artisan('questions:import', ['path' => $path] + $args)->assertFailed();
            $this->app->instance('env', 'preview');
            $this->artisan('questions:import', ['path' => $path] + $args)->assertSuccessful();
        });
        $this->assertDatabaseCount('revision_reviews', 0);
        $this->assertDatabaseHas('revision_events', ['kind' => 'published', 'reason' => 'Inclusão direta na prévia por autorização do mantenedor.']);
        expect(QuestionRevision::eligible()->count())->toBe(1);
        config(['questions.preview_authorization' => 'Outro lote']);
        expect(QuestionRevision::eligible()->count())->toBe(0);
    } finally {
        $this->app->instance('env', 'testing');
    }
});

it('simula a mesma cadeia de publicação e identifica mudança editorial incompatível', function (): void {
    $first = importExample();
    $first->rights->license = 'CC0-1.0';
    $next = static function (object $previous): object {
        $document = clone $previous;
        $document->revision++;
        $document->change_kind = 'editorial';
        $document->options = array_map(fn (object $option): object => (object) array_replace(
            (array) $option, ['id' => (string) Str::uuid()],
        ), $previous->options);

        return $document;
    };
    $second = $next($first);
    $second->explanation_md = 'Explicação com ajuste editorial.';
    $args = ['--actor' => $this->administrator->id, '--publish' => true];
    importWithFile([$first, $second], function (string $path) use ($args): void {
        $this->artisan('questions:import', ['path' => $path, '--dry-run' => true] + $args)
            ->expectsOutputToContain('publicaria')->assertSuccessful();
        $this->assertDatabaseEmpty('question_revisions');
        $this->artisan('questions:import', ['path' => $path] + $args)->assertSuccessful();
    });
    $this->assertDatabaseCount('question_revisions', 2);

    $third = $next($second);
    $third->stem_md = 'Novo enunciado fictício da mesma questão.';
    importWithFile($third, function (string $path) use ($args, $third): void {
        foreach ([true, false] as $simulate) {
            $this->artisan('questions:import', ['path' => $path, '--dry-run' => $simulate] + $args)
                ->expectsOutputToContain('publicacao_recusada')->expectsOutputToContain('$.change_kind')
                ->expectsOutputToContain($third->id)->assertFailed();
        }
    });
    $this->assertDatabaseCount('question_revisions', 2);
});

it('exige parecer independente nas duas entradas CLI fora do ambiente local e de testes', function (): void {
    $document = importExample();
    $document->rights->license = 'CC0-1.0';
    $actor = ['--actor' => $this->administrator->id];
    $this->app->instance('env', 'production');
    try {
        importWithFile($document, function (string $path) use ($actor): void {
            $args = ['path' => $path] + $actor;
            $this->artisan('questions:import', $args + ['--publish' => true, '--dry-run' => true])
                ->expectsOutputToContain('$.publication')->assertFailed();
            $this->artisan('questions:import', $args + ['--publish' => true])->assertFailed();
            $this->assertDatabaseEmpty('question_revisions');
            $this->artisan('questions:import', $args)->assertSuccessful();
        });

        $revision = QuestionRevision::query()->sole();
        $command = ['revisions' => [$revision->id]] + $actor;
        $this->artisan('questions:publish', $command)->assertFailed();
        $this->assertDatabaseEmpty('revision_reviews');

        $reviews = app(ManageQuestionReview::class);
        $reviews->submit($this->administrator, $revision, $revision->draft_version);
        $revision->refresh();
        $reviews->decide(catalogActor(UserRole::Reviewer), $revision, [
            'verdict' => 'approved', 'reviewed_hash' => $revision->content_hash,
            'checklist' => array_fill_keys(array_keys(ManageQuestionReview::CHECKLIST), true),
        ]);
        $this->artisan('questions:publish', $command)->assertSuccessful();
        expect($revision->fresh()->status)->toBe('published');
    } finally {
        $this->app->instance('env', 'testing');
    }
});

it('rejeita ator ausente ou sem autorização antes de abrir o arquivo', function (): void {
    $author = User::query()->where('role', UserRole::Author->value)->sole();
    $this->artisan('questions:import', ['path' => 'inexistente'])->expectsOutputToContain('ator_explicito_invalido')->assertFailed();
    $this->artisan('questions:import', ['path' => 'inexistente', '--actor' => $author->id])
        ->expectsOutputToContain('ator_sem_permissao')->assertFailed();
});

it('filtra por prova e libera somente o gabarito solicitado depois de responder', function (): void {
    $question = importExample();
    $question->feedback_kind = 'official_key';
    $question->explanation_md = 'MARCADOR_PRIVADO_DO_GABARITO';
    $actor = $this->administrator->id;

    importWithFile($question, fn ($path) => $this->artisan('questions:import', ['path' => $path, '--actor' => $actor])
        ->expectsOutputToContain('formato_de_correcao_exige_fonte_oficial')->assertFailed()->run());

    $question->source = (object) [
        'kind' => 'official_exam', 'organizer' => 'Banca fictícia', 'exam' => 'Prova de teste',
        'year' => 2025, 'number' => '1', 'locator' => 'Caderno 1, página 2',
        'source_url' => 'https://example.test/prova', 'official_key_url' => 'https://example.test/gabarito',
    ];
    $question->rights->license = 'CC0-1.0';
    importWithFile($question, fn ($path) => $this->artisan('questions:import', [
        'path' => $path, '--actor' => $actor, '--publish' => true,
    ])->assertSuccessful()->run());

    $this->get(route('catalog.index', ['exam' => 'Prova de teste', 'organization' => 'banca fictícia']))
        ->assertOk()->assertSee('1 questão disponível')->assertSeeText('Gabarito oficial')->assertDontSee('MARCADOR_PRIVADO_DO_GABARITO');
    $this->get(route('paper.edition', ['exam' => 'Prova de teste']))
        ->assertOk()->assertSeeText('Gabarito oficial')->assertDontSee('MARCADOR_PRIVADO_DO_GABARITO');
    $this->get(route('catalog.index', ['exam' => 'Outra prova']))->assertOk()->assertSee('Nenhuma questão disponível com esses filtros.');
    $this->actingAs(User::factory()->create())->post(route('practice.start'), ['count' => 1, 'exam' => 'Prova de teste'])->assertRedirect();

    $session = StudySession::query()->sole();
    Livewire::test(PracticeSession::class, ['publicId' => $session->public_id])
        ->assertSeeText('Caderno 1, página 2')
        ->assertDontSee($question->references[0]->locator)
        ->assertDontSee('MARCADOR_PRIVADO_DO_GABARITO')
        ->assertDontSee('https://example.test/gabarito')
        ->assertDontSee('Alternativa correta')
        ->set('selection', $question->options[0]->id)
        ->call('submit')
        ->assertSee('Ver gabarito')
        ->assertDontSee('https://example.test/gabarito')
        ->assertDontSee('Alternativa correta')
        ->call('explain')
        ->assertSee('https://example.test/gabarito')
        ->assertSee('Gabarito oficial')
        ->assertSee('Alternativa correta')
        ->assertDontSee('Análise das alternativas');
});

it('reconstrói a agenda por licença ao alternar o acervo local e preserva a suspensão', function (): void {
    config(['questions.local_content' => true]);
    $document = importExample();
    $document->source = (object) [
        'kind' => 'official_exam', 'organizer' => 'Banca fictícia', 'exam' => 'Prova de teste',
        'year' => 2025, 'number' => '1', 'locator' => 'Questão 1',
        'source_url' => 'https://example.test/prova', 'official_key_url' => 'https://example.test/gabarito',
    ];
    $import = fn (string $path) => $this->artisan('questions:import', [
        'path' => $path, '--actor' => $this->administrator->id, '--publish' => true,
    ])->assertSuccessful()->run();
    importWithFile($document, $import);
    $student = User::factory()->create();
    $this->actingAs($student)->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $study = StudySession::query()->sole();
    Livewire::test(PracticeSession::class, ['publicId' => $study->public_id])->call('unknown');
    $question = $study->items()->sole()->revision->question;
    $agenda = app(ReviewAgenda::class);
    $agenda->suspend($student, $question, true);
    $document->revision++;
    $document->change_kind = 'editorial';
    $document->rights->license = 'CC0-1.0';
    foreach ($document->options as $option) {
        $option->id = (string) Str::uuid();
    }
    importWithFile($document, $import);
    $this->get(route('review.index'))->assertOk()->assertSeeText('Suspensa');
    config(['questions.local_content' => false]);
    expect($agenda->queue($student)->total())->toBe(0);
    $this->get(route('review.index'))->assertOk()->assertDontSeeText($document->stem_md);
    $this->get(route('study.performance'))->assertSeeText('Sem dados neste período.');
    $this->get(route('study.errors'))->assertDontSeeText($document->stem_md);
    $this->assertDatabaseHas('review_cards', ['stage' => null, 'due_at' => null, 'local_content' => false]);
    config(['questions.local_content' => true]);
    $this->get(route('review.index'))->assertOk()->assertSeeText('Suspensa');
    $agenda->suspend($student, $question, false);
    $this->assertDatabaseHas('review_cards', ['stage' => 0, 'suspended_at' => null, 'local_content' => true]);
    $this->assertDatabaseCount('attempts', 1);
    $this->assertDatabaseCount('review_events', 1);
});

it('separa questões oficiais, originais e adaptadas com o mesmo nome de edição', function (): void {
    $edition = 'Edição de teste';
    $batch = [];
    foreach (['original', 'adapted', 'official_exam'] as $kind) {
        $question = importExample();
        $question->id = (string) Str::uuid();
        $question->stem_md = 'Enunciado '.$kind;
        foreach ($question->options as $option) {
            $option->id = (string) Str::uuid();
        }
        $question->rights->license = 'CC0-1.0';
        $question->source = (object) ['kind' => $kind, 'exam' => $edition];
        if ($kind === 'adapted') {
            $question->source->source_url = 'https://example.test/adaptacao';
            $question->source->adaptation_notes = 'Texto adaptado para teste.';
        }
        if ($kind === 'official_exam') {
            $question->source = (object) [
                'kind' => $kind, 'organizer' => 'Banca fictícia', 'exam' => $edition,
                'year' => 2025, 'number' => '1', 'locator' => 'Questão 1',
                'source_url' => 'https://example.test/prova', 'official_key_url' => 'https://example.test/gabarito',
            ];
        }
        $batch[] = $question;
    }
    importWithFile($batch, fn ($path) => $this->artisan('questions:import', [
        'path' => $path, '--actor' => $this->administrator->id, '--publish' => true,
    ])->assertSuccessful()->run());

    $this->get(route('catalog.index'))->assertSeeText('3 questões disponíveis');
    $this->get(route('paper.index'))->assertOk()->assertSeeText('1 questão no banco');
    $this->get(route('catalog.index', ['exam' => $edition]))->assertOk()->assertSeeText('Enunciado official_exam')
        ->assertDontSeeText('Enunciado original')->assertDontSeeText('Enunciado adapted');
    $this->actingAs(User::factory()->create())->post(route('exam.start'), ['exam' => $edition, 'count' => 2])->assertSessionHasErrors('count');
    $this->post(route('exam.start'), ['exam' => $edition, 'count' => 1])->assertRedirect();
    expect(StudySession::query()->sole()->items()->sole()->revision->origin)->toBe('official_exam');
});

it('distingue edições homônimas e pagina a lista de provas e o seletor do catálogo', function (): void {
    $batch = [];
    $metadata = [['Prova anual', 2024, 'Banca A'], ['Prova anual', 2025, 'Banca A'], ['Prova anual', 2025, 'Banca B']];
    foreach (range(1, 251) as $number) {
        $metadata[] = [sprintf('Edição %03d', $number), 2025, 'Banca A'];
    }
    foreach ($metadata as [$edition, $year, $organization]) {
        $doc = importExample();
        $doc->id = (string) Str::uuid();
        $doc->stem_md = "Questão fictícia $edition $year $organization";
        $doc->rights->license = 'CC0-1.0';
        foreach ($doc->options as $option) {
            $option->id = (string) Str::uuid();
        }
        $doc->source = (object) [
            'kind' => 'official_exam', 'exam' => $edition, 'year' => $year, 'organizer' => $organization,
            'number' => '1', 'locator' => 'Questão 1', 'source_url' => 'https://example.test/prova',
            'official_key_url' => 'https://example.test/gabarito',
        ];
        $batch[] = $doc;
    }
    importWithFile($batch, fn ($path) => $this->artisan('questions:import', [
        'path' => $path, '--actor' => $this->administrator->id, '--publish' => true,
    ])->assertSuccessful()->run());
    $this->get(route('paper.index', ['year' => 2025, 'page' => 13]))->assertOk()->assertSeeText('Edição 251')
        ->assertSee('year=2025&amp;page=12', false);
    $this->get(route('catalog.index', ['edition_page' => 6, 'year' => 2025]))->assertOk()
        ->assertSee('value="Edição 251"', false)->assertSee('year=2025&amp;edition_page=5', false);
    $filter = ['exam' => 'Prova anual'];
    $selected = $filter + ['year' => 2025, 'organization' => 'Banca B'];
    $this->get(route('paper.index', $filter))->assertOk()->assertSeeText('Prova anual · 2024 · Banca A')
        ->assertSeeText('Prova anual · 2025 · Banca B')->assertSee(route('paper.edition', $selected));
    $this->get(route('paper.edition', $selected))->assertOk()->assertSeeText('Treinar 1 questão');
    $this->actingAs(User::factory()->create())->get(route('exam.index', $filter))->assertRedirect(route('paper.index', $filter));
    $this->post(route('exam.start'), $filter + ['count' => 2])->assertSessionHasErrors('exam');
    $this->post(route('practice.start'), $filter + ['year' => 2025, 'count' => 1])->assertSessionHasErrors('exam');
    $this->assertDatabaseCount('study_sessions', 0);
    $this->post(route('exam.start'), $selected + ['count' => 1])->assertRedirect();
    $item = StudySession::query()->sole()->items()->sole();
    expect($item->revision->question->public_id)->toBe($batch[2]->id);
});

it('separa os dias do ENEM e fixa apenas a língua escolhida no simulado', function (): void {
    $batch = [];
    foreach ([['Inglês', 1], ['Espanhol', 1], [null, 136]] as [$language, $number]) {
        $question = importExample();
        $question->id = (string) Str::uuid();
        $question->stem_md = 'Item fictício '.($language ?? 'Matemática');
        foreach ($question->options as $option) {
            $option->id = (string) Str::uuid();
        }
        $question->source = (object) [
            'kind' => 'official_exam', 'organizer' => 'Banca fictícia', 'exam' => 'ENEM 2024',
            'year' => 2024, 'number' => (string) $number, 'locator' => "Questão {$number}",
            'source_url' => 'https://example.test/prova', 'official_key_url' => 'https://example.test/gabarito',
        ];
        if ($language !== null) {
            $question->source->role = $language;
            $question->taxonomy->area = 'linguagens';
            $question->taxonomy->discipline = 'idiomas';
            $question->taxonomy->topic = 'leitura';
            $question->objective_key = 'leitura';
        } else {
            $question->taxonomy = (object) ['area' => 'matematica', 'discipline' => 'aritmetica', 'topic' => 'divisibilidade'];
            $question->objective_key = 'multiplos-de-quatro';
        }
        $question->rights->license = 'CC0-1.0';
        $batch[] = $question;
    }
    $parent = null;
    $kind = null;
    foreach (['area' => 'linguagens', 'discipline' => 'idiomas', 'topic' => 'leitura'] as $level => $slug) {
        $parent = DB::table('subjects')->insertGetId(['slug' => $slug, 'label' => $slug, 'kind' => $level, 'parent_id' => $parent, 'parent_kind' => $kind]);
        $kind = $level;
    }
    DB::table('learning_objectives')->insert(['key' => 'leitura', 'label' => 'Leitura', 'topic_id' => $parent]);
    importWithFile($batch, fn ($path) => $this->artisan('questions:import', [
        'path' => $path, '--actor' => $this->administrator->id, '--publish' => true,
    ])->assertSuccessful()->run());

    $this->actingAs(User::factory()->create());
    $filters = ['exam' => 'ENEM 2024', 'exam_day' => 1, 'language' => 'espanhol'];
    $this->get(route('catalog.index', $filters))->assertOk()->assertSeeText('Item fictício Espanhol')
        ->assertDontSeeText('Item fictício Inglês')->assertDontSeeText('Item fictício Matemática');
    $this->get(route('exam.index', $filters))->assertOk()->assertViewHas('defaultDuration', 330);
    $this->post(route('exam.start'), $filters + ['count' => 1])->assertRedirect();
    $session = StudySession::query()->sole();
    expect($session->filters['language'])->toBe('espanhol')
        ->and($session->items()->sole()->revision->stem_md)->toBe('Item fictício Espanhol');
    $this->get(route('exam.index', ['exam' => 'ENEM 2024', 'exam_day' => 2]))
        ->assertOk()->assertViewHas('available', 1)->assertViewHas('defaultDuration', 300);
    $this->post(route('exam.start'), ['exam_day' => 2] + $filters)->assertSessionHasErrors('exam_day');
    $this->post(route('exam.start'), ['exam' => 'Outra prova'] + $filters)->assertSessionHasErrors('exam_day');
    $this->assertDatabaseCount('study_sessions', 1);
    $edition = ['exam' => 'ENEM 2024'];
    $fromMath = $edition + ['area' => 'matematica', 'topic' => 'divisibilidade'];
    $dayOne = $edition + ['exam_day' => 1, 'language' => 'ingles'];
    foreach ([['topic' => 'leitura'], ['discipline' => 'idiomas'], ['role' => 'Inglês']] as $filter) {
        $selection = $dayOne + $filter;
        $spanish = $filters + array_diff_key($filter, ['role' => true]);
        foreach (['catalog.index', 'exam.index'] as $route) {
            $days = $this->get(route($route, $selection))->assertOk()->viewData('days');
            expect($days[0]['active'])->toBeTrue()
                ->and($days[1]['filters'])->toEqual($spanish)
                ->and($days[2]['filters'])->toEqual($edition + ['exam_day' => 2]);
        }
        $this->get(route('catalog.index', $selection))->assertSeeText('Item fictício Inglês')->assertDontSeeText('Item fictício Espanhol');
        $this->get(route('exam.index', $selection))->assertViewHas('available', 1);
    }
    $empty = $dayOne + ['topic' => 'ausente'];
    $this->get(route('catalog.index', $empty))->assertOk()->assertSeeText('Nenhuma questão disponível');
    $this->get(route('exam.index', $empty))->assertOk()->assertViewHas('available', 0);
    $this->get(route('exam.index', $fromMath))->assertOk()->assertSee(route('exam.index', $dayOne))
        ->assertSeeText('Ao trocar de dia ou idioma');
    $this->get(route('exam.index', $dayOne))->assertOk()->assertViewHas('available', 1);
    $this->get(route('catalog.index', $filters + ['area' => 'linguagens']))->assertOk()
        ->assertSee(route('catalog.index', $edition + ['exam_day' => 2]));
    $this->get(route('catalog.index', $dayOne + ['area' => 'linguagens', 'number' => 1]))->assertOk()
        ->assertSeeText('Item fictício Inglês')->assertDontSeeText('Item fictício Espanhol')
        ->assertSeeText('Remover filtros incompatíveis');
    $this->get(route('paper.edition', $edition))->assertOk()->assertSeeText('Escolha o dia e o idioma')
        ->assertDontSeeText('Montar simulado');
    $this->get(route('paper.edition', $dayOne))->assertOk()->assertSeeText('Treinar 1 questão')->assertSeeText('Montar simulado');
    $this->get(route('catalog.index', $edition))->assertOk()->assertSeeText('Escolha o dia e o idioma');
    $this->post(route('practice.start'), $edition + ['count' => 1])->assertRedirect();
    $practice = StudySession::where('mode', 'practice')->sole();
    expect($practice->items()->sole()->revision->stem_md)->toBe('Item fictício Inglês');
});

it('recebe denúncias até a última posição do simulado de INSS', function (): void {
    $batch = [];
    $edition = ListEligibleQuestions::INSS_2022;
    foreach (range(1, 112) as $number) {
        $doc = importExample();
        $doc->id = (string) Str::uuid();
        $doc->stem_md = "Questão fictícia $number";
        $doc->rights->license = 'CC0-1.0';
        foreach ($doc->options as $option) {
            $option->id = (string) Str::uuid();
        }
        $doc->source = (object) [
            'kind' => 'official_exam', 'exam' => $edition, 'organizer' => 'Banca fictícia', 'year' => 2022,
            'number' => (string) $number, 'locator' => "Questão $number", 'source_url' => 'https://example.test/prova',
            'official_key_url' => 'https://example.test/gabarito',
        ];
        $batch[] = $doc;
    }
    importWithFile($batch, fn ($path) => $this->artisan('questions:import', [
        'path' => $path, '--actor' => $this->administrator->id, '--publish' => true,
    ])->assertSuccessful()->run());
    $student = User::factory()->create();
    $this->actingAs($student)->post(route('exam.start'), ['exam' => $edition, 'count' => 112])->assertRedirect();
    $session = StudySession::query()->sole();
    app(ExamSession::class)->finalize(practiceActor($student), $session->public_id, true);
    foreach ([99, 100, 112] as $position) {
        $params = ['simulado', $session->public_id, $position];
        $back = route('exam.show', ['session' => $session->public_id, 'questao' => $position]);
        $this->get($back)->assertOk()->assertSee(route('study.report', $params));
        $this->get(route('study.report', $params))->assertOk()->assertSeeText("Questão fictícia $position");
        $this->post(route('study.report.store', $params), ['revision' => 1, 'category' => 'error', 'description' => 'Conferir questão.'])->assertRedirect($back);
    }
    $this->get(route('study.report', ['simulado', $session->public_id, 113]))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('study.report', ['simulado', $session->public_id, 112]))->assertNotFound();
    $this->assertDatabaseCount('question_reports', 3);
});

it('encerra uma prova completa de 80 questões na ordem do caderno', function (): void {
    $batch = [];
    foreach (range(1, 80) as $number) {
        $question = importExample();
        $question->id = (string) Str::uuid();
        $question->stem_md = "Questão fictícia de número {$number}. ".$question->stem_md;
        foreach ($question->options as $option) {
            $option->id = (string) Str::uuid();
        }
        $question->source = (object) [
            'kind' => 'official_exam', 'organizer' => 'Banca fictícia', 'exam' => '44º Exame de Ordem Unificado',
            'year' => 2025, 'number' => (string) $number, 'locator' => "Questão {$number}",
            'source_url' => 'https://example.test/prova', 'official_key_url' => 'https://example.test/gabarito',
        ];
        $question->rights->license = 'CC0-1.0';
        $batch[] = $question;
    }
    importWithFile($batch, fn ($path) => $this->artisan('questions:import', [
        'path' => $path, '--actor' => $this->administrator->id, '--publish' => true,
    ])->assertSuccessful()->run());

    $student = User::factory()->create();
    $path = ['objetivo' => 'oab', 'atividade' => '44-exame'];
    $this->actingAs($student)->get(route('exam.index', ['exam' => '44º Exame de Ordem Unificado']))
        ->assertViewHas('defaultCount', 80)->assertViewHas('defaultDuration', 300);
    $this->actingAs($student)->post(route('exam.start'), $path + ['count' => 91])->assertSessionHasErrors('count');
    $this->post(route('exam.start'), $path + ['count' => 80, 'duration' => 300])->assertRedirect();
    $session = StudySession::query()->sole();
    $first = $session->items()->where('position', 1)->sole();
    $last = $session->items()->where('position', 80)->sole();
    expect($first->revision->stem_md)->toStartWith('Questão fictícia de número 1.')
        ->and($last->revision->stem_md)->toStartWith('Questão fictícia de número 80.');
    $exam = app(ExamSession::class);
    $actor = practiceActor($student);
    $finish = function (StudySession $session, int $queryLimit) use ($exam, $actor): void {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            expect($exam->finalize($actor, $session->public_id, true))->toBe('result');
            expect(count(DB::getQueryLog()))->toBeLessThanOrEqual($queryLimit);
        } finally {
            DB::disableQueryLog();
        }
    };
    $finish($session, 18);
    $this->assertDatabaseHas('exam_results', ['session_id' => $session->id, 'total' => 80, 'blank' => 80]);
    $this->assertDatabaseCount('review_events', 80);
    expect(app(ReviewAgenda::class)->refresh($student))->toBeFalse();
    $this->assertDatabaseCount('review_cards', 0);

    $this->post(route('exam.start'), $path + ['count' => 80])->assertRedirect();
    $mixed = StudySession::query()->where('status', 'active')->sole();
    DB::update(<<<'SQL'
        update session_items set selected_option_id = options.id
        from options where options.revision_id = session_items.revision_id and options.is_correct
        and session_items.session_id = ? and session_items.position <= 40
        SQL, [$mixed->id]);
    $finish($mixed, 22);
    $this->assertDatabaseHas('exam_results', ['session_id' => $mixed->id, 'correct' => 40, 'blank' => 40]);
    $this->assertDatabaseCount('review_cards', 40);
    $this->assertDatabaseCount('review_events', 160);
    expect($exam->finalize($actor, $mixed->public_id, true))->toBe('result');
    $this->assertDatabaseCount('review_events', 160);
});

it('rejeita 1.0, formato de data inválido e obtenção externa de mídia', function (): void {
    $actor = $this->administrator->id;
    $this->artisan('questions:import', ['path' => base_path('content/fixtures/legacy-busca-binaria.v1.0.json'), '--actor' => $actor])
        ->expectsOutputToContain('schema_')->assertFailed();

    $question = importExample();
    $question->provenance->created_on = '2026-02-30';
    importWithFile($question, fn ($path) => $this->artisan('questions:import', ['path' => $path, '--actor' => $actor])
        ->expectsOutputToContain('schema_')->assertFailed()->run());

    $question = importExample();
    $question->media_ids = [(string) Str::uuid()];
    importWithFile($question, fn ($path) => $this->artisan('questions:import', ['path' => $path, '--actor' => $actor])
        ->expectsOutputToContain('midia_nao_autorizada')->assertFailed()->run());
    $this->assertDatabaseCount('questions', 0);
});

it('aceita mídia registrada pelo ator com alt e declaração no contrato', function (): void {
    $asset = app(StoreEditorialMedia::class)->handle($this->administrator, [
        'image' => UploadedFile::fake()->image('diagrama.webp', 24, 24),
        'license_code' => 'CC0-1.0', 'rights_evidence' => 'Diagrama sintético', 'attribution' => 'Laboratório',
    ]);
    $question = importExample();
    $question->stem_md .= "\n\n![Divisão em duas partes](asset:$asset)";
    $question->media_ids = [$asset];
    $actor = $this->administrator->id;

    importWithFile($question, fn ($path) => $this->artisan('questions:import', [
        'path' => $path, '--actor' => $actor, '--dry-run' => true,
    ])->assertSuccessful()->run());
    $this->assertDatabaseCount('question_revisions', 0);

    importWithFile($question, fn ($path) => $this->artisan('questions:import', [
        'path' => $path, '--actor' => $actor,
    ])->assertSuccessful()->run());
    $draft = QuestionRevision::query()->sole();
    expect($draft->media_bindings)->toBe(['prompt' => [$asset], 'feedback' => []]);
    $this->actingAs($this->administrator)->get(route('editorial.show', $draft))
        ->assertOk()->assertSee('alt="Divisão em duas partes"', false);
});

it('insere revisões em sequência e rejeita lote completo se houver lacuna ou duplicação de alternativa', function (): void {
    $actor = $this->administrator->id;
    $original = importExample();
    $later = importExample();
    $later->revision = 3;
    $later->change_kind = 'editorial';
    foreach ($later->options as $option) {
        $option->id = (string) Str::uuid();
    }

    importWithFile([$original, $later], fn ($path) => $this->artisan('questions:import', ['path' => $path, '--actor' => $actor])
        ->expectsOutputToContain('sequencia_de_revisao_invalida')->assertFailed()->run());
    $this->assertDatabaseCount('questions', 0);

    $later->revision = 2;
    $sameOption = $later->options[0]->id;
    $later->options[0]->id = $original->options[0]->id;
    importWithFile([$later, $original], fn ($path) => $this->artisan('questions:import', ['path' => $path, '--actor' => $actor])
        ->expectsOutputToContain('uuid_de_opcao_reutilizado')->assertFailed()->run());
    $this->assertDatabaseCount('questions', 0);

    $later->options[0]->id = $sameOption;
    importWithFile([$later, $original], fn ($path) => $this->artisan('questions:import', ['path' => $path, '--actor' => $actor])->assertSuccessful()->run());
    $this->assertDatabaseCount('questions', 1);
    expect(QuestionRevision::query()->orderBy('id')->pluck('revision_no')->all())->toBe([1, 2]);
});

it('detecta edição local e não grava o restante do lote em conflito', function (): void {
    $actor = $this->administrator->id;
    $this->artisan('questions:import', ['path' => base_path('content/examples/busca-binaria.json'), '--actor' => $actor])->assertSuccessful();

    $revision = QuestionRevision::query()->sole();
    DB::table('question_revisions')->where('id', $revision->id)->increment('draft_version');

    $this->artisan('questions:import', ['path' => base_path('content/examples/lote.json'), '--actor' => $actor])
        ->expectsOutputToContain('conflito_de_revisao')->assertFailed();
    $this->assertDatabaseCount('questions', 1);
    $this->assertDatabaseCount('revision_events', 1);
});

it('executa os vetores do contrato e verifica as relações no PostgreSQL', function (): void {
    $cases = json_decode((string) file_get_contents(base_path('content/fixtures/contract-cases.json')), true, flags: JSON_THROW_ON_ERROR);
    $at = function (mixed &$root, array $path): mixed {
        foreach ($path as $key) {
            $root = is_array($root) ? $root[$key] : $root->{$key};
        }

        return $root;
    };

    foreach ($cases as $case) {
        $document = importExample($case['base'] === 'tf' ? 'certo-errado' : 'busca-binaria');

        foreach ($case['operations'] as $operation) {
            $path = $operation['path'];
            $key = array_pop($path);
            $parent = &$document;

            foreach ($path as $part) {
                if (is_array($parent)) {
                    $parent = &$parent[$part];
                } else {
                    $parent = &$parent->{$part};
                }
            }

            if ($operation['op'] === 'delete') {
                if (is_array($parent)) {
                    unset($parent[$key]);
                } else {
                    unset($parent->{$key});
                }
            } else {
                $source = $document;
                $value = $operation['op'] === 'copy'
                    ? json_decode(json_encode($at($source, $operation['from']), JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR)
                    : (is_array($operation['value']) && ! array_is_list($operation['value']) ? (object) $operation['value'] : $operation['value']);
                if (is_array($parent)) {
                    $parent[$key] = $value;
                } else {
                    $parent->{$key} = $value;
                }
            }
            unset($parent);
        }

        // The reference checker does not have a database to evaluate first revision constraints.
        $expected = $case['expected_valid'] && $case['name'] !== 'revision_two_substantive_contract_only';
        $exit = importWithFile($document, fn ($path) => Artisan::call('questions:import', [
            'path' => $path, '--actor' => $this->administrator->id, '--dry-run' => true,
        ]));

        $this->assertSame($expected ? 0 : 1, $exit, $case['name'].': '.Artisan::output());
    }

    $this->assertDatabaseCount('questions', 0);
});
