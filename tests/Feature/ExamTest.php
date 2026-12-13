<?php

use App\Actions\Exam\ExamSession;
use App\Livewire\ExamRoom;
use App\Models\StudySession;
use App\Models\User;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    publishCatalogDraft(catalogDraft('Problema de simulado A'));
    publishCatalogDraft(catalogDraft('Problema de simulado B'));
    $this->student = User::factory()->create();
    $this->actor = practiceActor($this->student);
});

it('oferece simulado opcional sem tempo, fixa itens e protege a sessão e a correção', function (): void {
    $this->post(route('exam.start'), ['count' => 2])->assertRedirect(route('login'));
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 3])->assertSessionHasErrors('count');
    $this->assertDatabaseCount('study_sessions', 0);
    $this->post(route('exam.start'), ['count' => 2])->assertRedirect();
    $session = StudySession::query()->sole();
    expect($session->expires_at)->toBeNull()->and($session->items()->count())->toBe(2);
    $first = $session->items()->where('position', 1)->sole();
    $correct = $first->revision->options()->where('is_correct', true)->sole();
    $this->get(route('exam.show', $session->public_id))->assertOk()->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO')
        ->assertDontSee('Alternativa correta');

    Livewire::test(ExamRoom::class, ['publicId' => $session->public_id])->call('seeCorrection')->assertForbidden();
    Livewire::test(ExamRoom::class, ['publicId' => $session->public_id])
        ->set('selection', $correct->public_id)->set('marked', true)
        ->call('save', true)->assertSee('Resposta salva.')->assertSet('position', 2)->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
    expect($session->fresh()->cursor)->toBe(2);
    $this->assertDatabaseHas('session_items', ['id' => $first->id, 'marked' => true, 'version' => 1, 'selected_option_id' => $correct->id]);
    $this->assertDatabaseCount('attempts', 0);
    $this->actingAs(User::factory()->create())->get(route('exam.show', $session->public_id))->assertNotFound();
});

it('trata reenvio e versão de abas diferentes antes do fechamento atômico', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 2, 'duration' => 60])->assertRedirect();
    $session = StudySession::query()->sole();
    $item = $session->items()->orderBy('position')->firstOrFail();
    $option = $item->revision->options()->where('is_correct', true)->sole();
    $exam = app(ExamSession::class);
    $request = (string) Str::uuid();

    expect($exam->save($this->actor, $session->public_id, 1, 0, $option->public_id, true, $request))->toBe('saved');
    expect($exam->save($this->actor, $session->public_id, 1, 0, $option->public_id, true, $request))->toBe('saved');
    expect($exam->save($this->actor, $session->public_id, 1, 0, null, false, (string) Str::uuid()))->toBe('conflict');
    $this->assertDatabaseHas('session_items', ['id' => $item->id, 'version' => 1, 'selected_option_id' => $option->id]);

    expect($exam->finalize($this->actor, $session->public_id, false))->toBe('confirm');
    $this->assertDatabaseCount('attempts', 0);
    expect($exam->finalize($this->actor, $session->public_id, true))->toBe('result');
    expect($exam->finalize($this->actor, $session->public_id, true))->toBe('result');
    $this->assertDatabaseCount('attempts', 2);
    $this->assertDatabaseHas('exam_results', ['session_id' => $session->id, 'correct' => 1, 'blank' => 1]);
});

it('confirma a expiração antes de responder ao save tardio e mantém a correção reautorizada', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 2, 'duration' => 5])->assertRedirect();
    $session = StudySession::query()->sole();
    $item = $session->items()->orderBy('position')->firstOrFail();
    $correct = $item->revision->options()->where('is_correct', true)->sole();
    $exam = app(ExamSession::class);
    $exam->save($this->actor, $session->public_id, 1, 0, $correct->public_id, false, (string) Str::uuid());

    DB::table('study_sessions')->where('id', $session->id)->update(['expires_at' => DB::raw('clock_timestamp()')]);
    $late = (string) Str::uuid();
    expect($exam->save($this->actor, $session->public_id, 2, 0, null, false, $late))->toBe('expired');
    expect($exam->save($this->actor, $session->public_id, 2, 0, null, false, $late))->toBe('expired');
    $this->assertDatabaseHas('study_sessions', ['id' => $session->id, 'status' => 'expired']);
    $this->assertDatabaseHas('exam_results', ['session_id' => $session->id, 'correct' => 1, 'blank' => 1]);

    DB::table('questions')->where('id', $item->question_id)->update(['visibility' => 'withdrawn']);
    $result = $exam->view($this->actor, $session->public_id, 1, true);
    expect($result['outcome'])->toBe('invalid')->and(isset($result['explanation']))->toBeFalse();
    expect($result['original']['correct'])->toBe(1)->and($result['current']['invalid'])->toBe(1);
    $this->assertDatabaseHas('exam_results', ['session_id' => $session->id, 'correct' => 1, 'invalid' => 0]);
});

it('fecha pelo comando agendado e apresenta nota indisponível quando todas foram anuladas', function (): void {
    $this->actingAs($this->student)->post(route('exam.start'), ['count' => 2, 'duration' => 5])->assertRedirect();
    $session = StudySession::query()->sole();
    DB::table('study_sessions')->where('id', $session->id)->update(['expires_at' => DB::raw('clock_timestamp()')]);
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->artisan('questions:expire-exams')->assertSuccessful();
    $this->assertDatabaseCount('exam_results', 1);
    DB::table('question_revisions')->whereIn('id', $session->items()->pluck('revision_id'))->update(['validity' => 'annulled']);
    $this->get(route('exam.show', $session->public_id))->assertOk()->assertSeeText('Resultado original')
        ->assertSeeText('Resultado corrigido')->assertSeeText('Nota indisponível')->assertDontSee('MARCADOR_PRIVADO_EXPLICACAO');
});
