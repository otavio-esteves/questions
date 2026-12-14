<?php

use App\Actions\Editorial\SaveQuestionDraft;
use App\Actions\Exam\ExamSession;
use App\Actions\Practice\PracticeItem;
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
    $this->post(route('editorial.media.store'), $file())->assertRedirect(route('editorial.media.create'));
    $prompt = session('asset');
    $this->post(route('editorial.media.store'), $file())->assertRedirect(route('editorial.media.create'));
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
        ->assertSee('alt="Ilustração da alternativa"', false)->assertDontSee($feedback)->assertDontSee('Descrição exclusiva da solução');
    $response = $this->get($promptRoute)->assertOk()->assertHeader('Content-Type', 'image/png');
    expect($response->getContent())->toStartWith("\x89PNG");
    $this->get($feedbackRoute)->assertNotFound();
    $this->actingAs(User::factory()->create())->get($promptRoute)->assertNotFound();

    app(PracticeItem::class)->submit(StudyActor::forUser($student), $study->public_id, 1, (string) Str::uuid(), 'unknown', null);
    $this->actingAs($student)->get($feedbackRoute)->assertNotFound();
    $this->get(route('practice.show', $study->public_id))->assertOk()->assertDontSee($feedback);
    Livewire::test(PracticeSession::class, ['publicId' => $study->public_id])
        ->call('explain')->assertSee($signedFeedbackRoute)->assertSee('Descrição exclusiva da solução');
    $this->get($signedFeedbackRoute)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs(User::factory()->create())->get($signedFeedbackRoute)->assertNotFound();
    $this->actingAs(catalogActor(UserRole::Admin))->post(route('editorial.media.withdraw', [$revision, $feedback]), ['reason' => 'Retirada de teste'])
        ->assertRedirect(route('editorial.show', $revision));
    Storage::disk('privacy')->assertExists('media-withdrawal-ledger/'.$feedback.'.json');
    $this->actingAs($student)->get($signedFeedbackRoute)->assertNotFound();
    $this->get(route('practice.show', $study->public_id))->assertOk()->assertDontSee('Descrição exclusiva da solução');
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
    expect($exams->finalize($actor, $exam->public_id, true))->toBe('result');
    $this->assertDatabaseHas('exam_results', ['session_id' => $exam->id, 'invalid' => 1, 'correct' => 0]);
    $this->assertDatabaseHas('attempts', ['session_item_id' => $exam->items()->sole()->id, 'outcome' => 'invalid', 'option_id' => $option->id]);
});
