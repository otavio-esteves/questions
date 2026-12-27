<?php

use App\Actions\Editorial\SaveQuestionDraft;
use App\Actions\Exam\ExamSession;
use App\Actions\Practice\PracticeItem;
use App\Editorial\EditorialRevision;
use App\Enums\UserRole;
use App\Livewire\PracticeSession;
use App\Models\LearningObjective;
use App\Models\StudySession;
use App\Models\User;
use App\Study\StudyActor;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('revalida o lote da prévia no treino, na correção e na mídia', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $author = catalogActor(UserRole::Author);
    $this->actingAs($author)->post(route('editorial.media.store'), [
        'image' => UploadedFile::fake()->image('figura.png', 1440, 800),
        'license_code' => 'permission-specific', 'rights_evidence' => 'Lote A', 'attribution' => 'Imagem fictícia',
    ])->assertRedirect();
    $asset = session('asset');
    $draft = catalogOfficialDraft("Item fictício ![Figura](asset:$asset)", 'Prova fictícia');
    $draft->forceFill(['license_code' => 'permission-specific', 'rights_evidence' => 'Lote A']);
    $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
    publishCatalogDraft($draft);
    config(['questions.public_preview' => true, 'questions.preview_papers' => true, 'questions.preview_authorization' => 'Lote A']);
    $student = User::factory()->create();
    $this->actingAs($student)->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $session = StudySession::query()->sole();
    $media = route('study.media', ['treino', $session->public_id, 1, 'questao', $asset]);
    $back = route('practice.show', ['session' => $session->public_id, 'questao' => 1]);
    $this->get($media)->assertOk();
    $this->get(route('practice.show', $session->public_id))->assertOk()
        ->assertSee('width="1440" height="800"', false)->assertSee('src="'.$media.'?preview=1"', false)
        ->assertSee('href="'.$media.'"', false);
    $preview = $this->get($media.'?preview=1')->assertOk()->assertHeader('Content-Type', 'image/webp');
    expect($preview->baseResponse->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and(array_slice(getimagesizefromstring($preview->getContent()), 0, 2))->toBe([720, 400]);
    $actor = StudyActor::forUser($student);
    $practice = app(PracticeItem::class);
    $requestId = (string) Str::uuid();
    $practice->submit($actor, $session->public_id, 1, $requestId, 'unknown', null);
    $practice->advance($actor, $session->public_id, 1, (string) Str::uuid());
    $this->get($back)->assertOk()->assertSeeText('MARCADOR_PRIVADO_EXPLICACAO');
    config(['questions.preview_authorization' => 'Lote B']);
    $practice->submit($actor, $session->public_id, 1, $requestId, 'unknown', null);
    $this->assertDatabaseCount('attempts', 1);
    $this->get($back)->assertOk()->assertSeeText('Questão indisponível')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    $this->get($media)->assertNotFound();
    $this->get($media.'?preview=1')->assertNotFound();
    expect($practice->view($actor, $session->public_id)['review_positions'])->toBe([]);
    $this->get(route('practice.show', $session->public_id))->assertOk()->assertSeeText('Nota indisponível')
        ->assertSeeText('Indisponíveis')->assertDontSeeText('Acertos');
    config(['questions.preview_papers' => false, 'questions.preview_authorization' => null]);
    $this->get($media)->assertNotFound();
    $this->get($back)->assertOk()->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
});

it('impede seleção, retomada e pontuação quando a autorização atual exclui a imagem do enunciado', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $author = catalogActor(UserRole::Author);
    $this->actingAs($author)->post(route('editorial.media.store'), [
        'image' => UploadedFile::fake()->image('figura.png', 40, 40),
        'license_code' => 'permission-specific', 'rights_evidence' => 'Lote B', 'attribution' => 'Figura de teste',
    ])->assertRedirect();
    $id = session('asset');
    $draft = catalogOfficialDraft("Item fictício ![Diagrama de teste](asset:$id)", 'Prova fictícia');
    $draft->forceFill(['license_code' => 'permission-specific', 'rights_evidence' => 'Lote A']);
    $draft->forceFill(['content_hash' => EditorialRevision::hash($draft)])->save();
    publishCatalogDraft($draft);
    $student = User::factory()->create();
    $this->actingAs($student);
    $this->get(route('catalog.index', ['q' => 'diagrama']))->assertSeeText('Diagrama de teste');
    foreach (['asset', $id] as $term) {
        $this->get(route('catalog.index', ['q' => $term]))->assertSeeText('Nenhuma questão disponível');
    }
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $this->post(route('exam.start'), ['count' => 1])->assertRedirect();
    $practice = StudySession::query()->where('mode', 'practice')->sole();
    $exam = StudySession::query()->where('mode', 'exam')->sole();
    $actor = StudyActor::forUser($student);
    config(['questions.public_preview' => true, 'questions.preview_papers' => true, 'questions.preview_authorization' => 'Lote A']);
    $this->get(route('catalog.index'))->assertSeeText('Nenhuma questão disponível');
    $this->post(route('exam.start'), ['count' => 1])->assertSessionHasErrors('count');
    $this->get(route('study.media', ['treino', $practice->public_id, 1, 'questao', $id]))->assertNotFound();
    expect(app(PracticeItem::class)->view($actor, $practice->public_id)['phase'])->toBe('unavailable');
    $service = app(ExamSession::class);
    expect($service->view($actor, $exam->public_id, 1)['phase'])->toBe('unavailable');
    $service->finalize($actor, $exam->public_id, true);
    $this->assertDatabaseHas('exam_results', ['session_id' => $exam->id, 'invalid' => 1]);
    expect($service->view($actor, $exam->public_id, 1, true))->not->toHaveKeys(['stem', 'options', 'explanation']);
});

it('entrega imagens PNG somente no contexto e na fase autorizados', function (): void {
    Storage::fake('privacy');
    $this->seed(EditorialLaboratorySeeder::class);
    $author = catalogActor(UserRole::Author);
    $student = User::factory()->create();
    $file = fn () => [
        'image' => UploadedFile::fake()->image('foto.jpg', 40, 40),
        'license_code' => 'CC0-1.0', 'rights_evidence' => 'DIREITOS_DA_IMAGEM_PRIVADOS', 'attribution' => 'Imagem sintética',
    ];

    $this->actingAs($student)->post(route('editorial.media.store'), $file())->assertForbidden();
    $this->actingAs($author)->post(route('editorial.media.store'), [...$file(), 'license_code' => 'pending', 'image' => UploadedFile::fake()->create('ativa.svg', 12, 'image/svg+xml')])
        ->assertSessionHasErrors(['license_code', 'image']);
    $this->post(route('editorial.media.store'), [...$file(), 'attribution' => 'Crédito da pergunta'])->assertRedirect(route('editorial.media.create'));
    $prompt = session('asset');
    $this->post(route('editorial.media.store'), [...$file(), 'attribution' => 'Crédito da solução'])->assertRedirect(route('editorial.media.create'));
    $feedback = session('asset');

    $revision = app(SaveQuestionDraft::class)->handle($author, [
        'objective_id' => LearningObjective::where('key', 'multiplos-de-quatro')->value('id'),
        'difficulty' => 'easy', 'stem' => 'Qual é o número?', 'explanation' => "![Descrição exclusiva da solução](asset:$feedback)",
        'options' => [
            ['text' => "![Ilustração da alternativa](asset:$prompt)", 'explanation' => 'Correta'],
            ['text' => 'Outra alternativa', 'explanation' => 'Incorreta'],
        ],
        'correct' => 0, 'reference_title' => 'Referência', 'reference_locator' => 'Derivação',
        'license_code' => 'CC0-1.0', 'rights_evidence' => 'Direitos da questão de teste', 'attribution' => 'Laboratório',
    ]);
    publishCatalogDraft($revision);
    $this->actingAs(catalogActor(UserRole::Reviewer))->get(route('editorial.show', $revision))
        ->assertOk()->assertSeeText('DIREITOS_DA_IMAGEM_PRIVADOS');

    $this->actingAs($student)->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $study = StudySession::query()->sole();
    $promptRoute = route('study.media', ['treino', $study->public_id, 1, 'questao', $prompt]);
    $feedbackParams = ['treino', $study->public_id, 1, 'explicacao', $feedback];
    $feedbackRoute = route('study.media', $feedbackParams);
    $signedFeedbackRoute = URL::signedRoute('study.media', $feedbackParams, absolute: false);

    $this->get(route('practice.show', $study->public_id))->assertOk()->assertSee($promptRoute, false)
        ->assertSeeText('Crédito da pergunta')->assertDontSeeText('Crédito da solução')->assertDontSee('DIREITOS_DA_IMAGEM_PRIVADOS')
        ->assertSee('alt="Ilustração da alternativa"', false)->assertDontSee($feedback)->assertDontSee('Descrição exclusiva da solução');
    $response = $this->get($promptRoute)->assertOk()->assertHeader('Content-Type', 'image/png');
    expect($response->getContent())->toStartWith("\x89PNG");
    $this->get($feedbackRoute)->assertNotFound();
    $this->actingAs(User::factory()->create())->get($promptRoute)->assertNotFound();

    app(PracticeItem::class)->submit(StudyActor::forUser($student), $study->public_id, 1, (string) Str::uuid(), 'unknown', null);
    $this->actingAs($student)->get($feedbackRoute)->assertNotFound();
    $this->get(route('practice.show', $study->public_id))->assertOk()->assertDontSee($feedback);
    Livewire::test(PracticeSession::class, ['publicId' => $study->public_id])
        ->call('explain')->assertSee($signedFeedbackRoute)->assertSee('Descrição exclusiva da solução')
        ->assertSee('data-study-src="'.$signedFeedbackRoute.'"', false)->assertSee('src=""', false)
        ->assertSeeText('Crédito da solução')->assertDontSee('DIREITOS_DA_IMAGEM_PRIVADOS');
    $this->get($signedFeedbackRoute)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs(User::factory()->create())->get($signedFeedbackRoute)->assertNotFound();
    $this->actingAs(catalogActor(UserRole::Admin))->post(route('editorial.media.withdraw', [$revision, $feedback]), ['reason' => 'Retirada de teste'])
        ->assertRedirect(route('editorial.show', $revision));
    Storage::disk('privacy')->assertExists('media-withdrawal-ledger/'.$feedback.'.json');
    $this->actingAs($student)->get($signedFeedbackRoute)->assertNotFound();
    Livewire::test(PracticeSession::class, ['publicId' => $study->public_id])
        ->call('explain')->assertDontSee('Descrição exclusiva da solução')->assertDontSeeText('Crédito da solução');
    expect($revision->fresh()->validity)->toBe('valid');

    $this->post(route('exam.start'), ['count' => 1])->assertRedirect();
    $exam = StudySession::query()->where('mode', 'exam')->sole();
    $actor = StudyActor::forUser($student);
    $exams = app(ExamSession::class);
    $option = $revision->options()->where('is_correct', true)->sole();
    expect($exams->save($actor, $exam->public_id, 1, 0, $option->public_id, false, (string) Str::uuid()))->toBe('saved');

    $admin = catalogActor(UserRole::Admin);
    $this->actingAs($admin)->post(route('editorial.media.withdraw', [$revision, $prompt]), ['reason' => 'Retirada da figura do enunciado'])
        ->assertRedirect(route('editorial.show', $revision));
    expect($revision->fresh()->validity)->toBe('annulled');
    $this->assertDatabaseHas('recovery_ledger', ['kind' => 'media', 'subject_id' => $prompt]);
    $this->assertDatabaseHas('revision_events', ['revision_id' => $revision->id, 'kind' => 'annulled']);

    $this->actingAs($student)->get(route('catalog.index'))->assertOk()->assertDontSeeText('Qual é o número?');
    $this->get(route('practice.show', $study->public_id))->assertOk()->assertSeeText('Questão indisponível');
    $this->get($promptRoute)->assertNotFound();
    $this->get($promptRoute.'?preview=1')->assertNotFound();
    expect($exams->finalize($actor, $exam->public_id, true))->toBe('result');
    $this->assertDatabaseHas('exam_results', ['session_id' => $exam->id, 'invalid' => 1, 'correct' => 0]);
    $this->assertDatabaseHas('attempts', ['session_item_id' => $exam->items()->sole()->id, 'outcome' => 'invalid', 'option_id' => $option->id]);
});
