<?php

use App\Actions\Exam\ExamSession;
use App\Actions\Practice\PracticeItem;
use App\Actions\Review\ReviewAgenda;
use App\Actions\Study\StudyPerformance;
use App\Enums\UserRole;
use App\Models\Attempt;
use App\Models\StudySession;
use App\Models\User;
use App\Study\StudyActor;
use Carbon\CarbonImmutable;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $draft = catalogDraft('Questão para revisar');
    publishCatalogDraft($draft);
    $this->revision = $draft->fresh();
    $this->student = User::factory()->create(['timezone' => 'UTC']);
    $this->actingAs($this->student);
});

it('separa brancos e respostas não sei sem mudar o denominador da taxa geral', function (): void {
    $this->post(route('exam.start'), ['count' => 1])->assertRedirect();
    $exam = StudySession::query()->where('mode', 'exam')->sole();
    $actor = StudyActor::forUser($this->student);
    app(ExamSession::class)->finalize($actor, $exam->public_id, true);

    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $practice = StudySession::query()->where('mode', 'practice')->sole();
    app(PracticeItem::class)->submit($actor, $practice->public_id, 1, (string) Str::uuid(), 'unknown', null);
    $performance = app(StudyPerformance::class)->handle($this->student, null, null);

    expect((array) $performance['first'][0])->toMatchArray(['total' => 1, 'correct' => 0, 'unknown' => 1])
        ->and((array) $performance['overall'][0])->toMatchArray(['total' => 1, 'correct' => 0, 'unknown' => 1, 'blank' => 1]);
    $this->assertDatabaseHas('attempts', ['session_item_id' => $practice->items()->sole()->id, 'user_id' => $this->student->id]);
});

function reviewEvent(User $user, CarbonImmutable $time, bool $correct): Attempt
{
    $session = StudySession::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
    $item = $session->items()->sole();
    $revision = $item->revision;
    $question = $revision->question;
    $option = $revision->options()->where('is_correct', $correct)->sole();

    return DB::transaction(function () use ($user, $item, $session, $revision, $question, $option, $time, $correct): Attempt {
        practiceActor($user)->lock();
        $attempt = new Attempt;
        $attempt->forceFill([
            'public_id' => (string) Str::uuid(), 'session_item_id' => $item->id, 'revision_id' => $revision->id,
            'question_id' => $question->id, 'option_id' => $option->id, 'kind' => 'selected', 'outcome' => $correct ? 'correct' : 'incorrect',
            'learning_generation' => $revision->learning_generation, 'current_generation_at_accept' => $question->learning_generation,
            'effective_at' => $time,
        ])->save();
        $session->forceFill(['status' => 'finalized', 'finalized_at' => $time])->save();
        app(ReviewAgenda::class)->record($user->id, $attempt, $question);

        return $attempt;
    });
}

it('usa a meia-noite local como limite exclusivo no histórico e no desempenho', function (string $day, string $instant, int $expected): void {
    $this->student->forceFill(['timezone' => 'America/New_York'])->save();
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    reviewEvent($this->student, CarbonImmutable::parse($instant), true);

    $filters = ['from' => $day, 'through' => $day];
    $history = $this->get(route('study.history', $filters))->assertOk()->viewData('entries');
    $performance = $this->get(route('study.performance', $filters))->assertOk();
    expect($history->total())->toBe($expected)
        ->and($performance->viewData('overall')[0]->total ?? 0)->toBe($expected)
        ->and($performance->viewData('first')[0]->total ?? 0)->toBe($expected);
})->with([
    'dia de 23 horas' => ['2026-03-08', '2026-03-09T04:30:00Z', 0],
    'dia de 25 horas' => ['2026-11-01', '2026-11-02T04:30:00Z', 1],
    'início do dia seguinte' => ['2026-11-01', '2026-11-02T05:00:00Z', 0],
]);

it('agenda simple-v1, preserva acerto antecipado e respeita suspensão', function (): void {
    $first = CarbonImmutable::parse('2026-12-01T12:00:00Z');
    $answer = function (string $at, bool $right): void {
        $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
        reviewEvent($this->student, CarbonImmutable::parse($at), $right);
    };

    $answer($first->toIso8601String(), true);
    $this->assertDatabaseHas('review_cards', ['user_id' => $this->student->id, 'stage' => 0]);
    $due = DB::table('review_cards')->value('due_at');
    expect(CarbonImmutable::parse($due)->equalTo($first->addDay()))->toBeTrue();
    $answer($first->addHours(23)->toIso8601String(), true);
    expect(DB::table('review_cards')->value('due_at'))->toBe($due);
    $answer($first->addDay()->toIso8601String(), true);
    $this->assertDatabaseHas('review_cards', ['user_id' => $this->student->id, 'stage' => 1]);

    $publicId = $this->revision->question->public_id;
    $this->post(route('review.suspend', $publicId))->assertRedirect();
    $this->get(route('review.index'))->assertSeeText('Suspensa');
    $answer(now()->addHour()->toIso8601String(), false);
    $this->assertDatabaseHas('review_cards', ['user_id' => $this->student->id, 'stage' => 1]);
    $this->post(route('review.reactivate', $publicId))->assertRedirect();
    $this->get(route('review.index'))->assertSeeText('Começar revisão');
    $this->post(route('review.start'))->assertRedirect();
    $this->assertDatabaseHas('study_sessions', ['mode' => 'review', 'user_id' => $this->student->id]);
});

it('usa a elegibilidade do treino para exibir, contar e iniciar revisões', function (): void {
    $official = catalogOfficialDraft('Questão oficial na agenda', 'ENEM 2024');
    publishCatalogDraft($official);
    $past = now()->subDays(2);
    foreach ([$this->revision, $official] as $question) {
        $this->post(route('practice.start'), ['question' => $question->question->public_id])->assertRedirect();
        reviewEvent($this->student, $past, false);
    }

    config(['questions.official_catalog_only' => true]);
    $agenda = app(ReviewAgenda::class);
    expect($agenda->availability($this->student)['due'])->toBe(1);
    $this->get(route('review.index'))->assertOk()->assertSeeText($official->stem_md)
        ->assertDontSeeText($this->revision->stem_md);
    $this->post(route('review.start'))->assertRedirect();
    expect(StudySession::query()->where('mode', 'review')->sole()->items()->sole()->revision_id)->toBe($official->id);
    $this->assertDatabaseCount('review_cards', 2);
});

it('reconstrói depois de anular e seleciona a primeira resposta global antes do período', function (): void {
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    reviewEvent($this->student, CarbonImmutable::parse('2026-12-01T12:00:00Z'), false);
    $this->post(route('practice.start'), ['count' => 1])->assertRedirect();
    reviewEvent($this->student, CarbonImmutable::parse('2026-12-12T12:00:00Z'), true);

    $performance = app(StudyPerformance::class)->handle($this->student, '2026-12-10', '2026-12-12');
    expect($performance['summary'])->toBe(['total' => 1, 'correct' => 1, 'blank' => 0]);
    expect($performance['first'])->toBeEmpty()->and((int) $performance['overall'][0]->correct)->toBe(1);
    $this->get(route('study.performance', ['from' => '2026-12-10', 'through' => '2026-12-12']))
        ->assertOk()->assertSeeText('Amostra pequena')->assertSeeText('Sem dados neste período.');
    $this->actingAs(catalogActor(UserRole::Admin))->post(route('editorial.annul', $this->revision), ['reason' => 'Falha no enunciado.'])
        ->assertRedirect();
    $this->actingAs($this->student)->get(route('review.index'))->assertOk()->assertDontSeeText('Questão para revisar');
    $this->assertDatabaseHas('review_cards', ['user_id' => $this->student->id, 'stage' => null, 'due_at' => null]);
    $this->assertDatabaseCount('review_events', 2);
});
