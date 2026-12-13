<?php

use App\Actions\Editorial\CreateQuestionRevision;
use App\Actions\Editorial\ManageQuestionReview;
use App\Actions\Editorial\RestrictQuestionRevision;
use App\Enums\UserRole;
use App\Models\QuestionRevision;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(EditorialLaboratorySeeder::class));

it('publica uma revisão posterior com novos UUIDs e mantém a anterior imutável', function (): void {
    $old = catalogDraft('Enunciado da versão original');
    publishCatalogDraft($old);
    $old->refresh();
    $question = $old->question;
    $oldHash = $old->content_hash;

    $new = app(CreateQuestionRevision::class)->handle(catalogActor(UserRole::Author), $old);
    expect($new->revision_no)->toBe(2)
        ->and($question->fresh()->current_revision_id)->toBe($old->id)
        ->and($new->options()->pluck('public_id')->intersect($old->options()->pluck('public_id'))->all())->toBe([]);

    $new->forceFill(['stem_md' => 'Enunciado da segunda versão'])->save();
    publishCatalogDraft($new);
    expect($question->fresh()->current_revision_id)->toBe($new->id)
        ->and($question->fresh()->learning_generation)->toBe(2)
        ->and($old->fresh()->content_hash)->toBe($oldHash)
        ->and($old->fresh()->validity)->toBe('valid')
        ->and($old->fresh()->access)->toBe('readable');
    $this->assertDatabaseHas('revision_events', ['revision_id' => $old->id, 'kind' => 'superseded']);
    $this->get(route('catalog.index'))->assertOk()->assertSeeText('Enunciado da segunda versão')->assertDontSeeText('Enunciado da versão original');

    expect(fn () => DB::transaction(fn () => DB::table('questions')->where('id', $question->id)
        ->update(['current_revision_id' => $old->id])))->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => DB::table('revision_events')->where('revision_id', $old->id)->delete()))
        ->toThrow(QueryException::class);
});

it('impede mudança pedagógica editorial e preserva geração quando muda a explicação', function (): void {
    $old = catalogDraft('Enunciado com objetivo estável');
    publishCatalogDraft($old);

    $create = app(CreateQuestionRevision::class);
    $author = catalogActor(UserRole::Author);
    $reviewer = catalogActor(UserRole::Reviewer);
    $invalid = $create->handle($author, $old);
    $invalid->forceFill(['stem_md' => 'Enunciado com objetivo diferente', 'change_kind' => 'editorial'])->save();
    $review = app(ManageQuestionReview::class);
    $review->submit($author, $invalid, 1);
    $invalid->refresh();

    expect(fn () => $review->decide($reviewer, $invalid, [
        'verdict' => 'approved', 'reviewed_hash' => $invalid->content_hash,
        'checklist' => array_fill_keys(array_keys(ManageQuestionReview::CHECKLIST), true),
    ]))->toThrow(ValidationException::class);
    expect($invalid->fresh()->status)->toBe('in_review');

    $presentation = $create->handle($author, $old);
    $presentation->forceFill(['explanation_md' => 'Referência organizada.', 'change_kind' => 'editorial'])->save();
    publishCatalogDraft($presentation);
    expect($presentation->fresh()->learning_generation)->toBe(1);
});

it('distingue a anulação de uma revisão da retirada de toda a questão', function (): void {
    Storage::fake('privacy');
    $old = catalogDraft('Questão no fluxo de restrição');
    publishCatalogDraft($old);
    $new = app(CreateQuestionRevision::class)->handle(catalogActor(UserRole::Author), $old);
    $new->forceFill(['stem_md' => 'Questão atual no fluxo de restrição'])->save();
    publishCatalogDraft($new);

    $this->actingAs(catalogActor(UserRole::Reviewer))->post(route('editorial.annul', $old), ['reason' => 'Teste.'])
        ->assertForbidden();

    $this->actingAs(catalogActor(UserRole::Admin))->post(route('editorial.annul', $old), ['reason' => 'Enunciado ambíguo.'])
        ->assertRedirect(route('editorial.index'));
    $this->assertDatabaseHas('revision_events', ['revision_id' => $old->id, 'kind' => 'annulled', 'reason' => 'Enunciado ambíguo.']);
    expect($old->fresh()->validity)->toBe('annulled')->and($old->fresh()->access)->toBe('readable')
        ->and($old->question->fresh()->current_revision_id)->toBe($new->id);
    $this->get(route('catalog.index'))->assertOk()->assertSeeText($new->stem_md);

    $this->post(route('editorial.withdraw', $new), ['reason' => 'Contestação de direitos.'])
        ->assertRedirect(route('editorial.index'));
    $this->get(route('catalog.index'))->assertOk()->assertDontSeeText($new->stem_md);
    $this->get(route('editorial.show', $new))->assertForbidden();
    $this->get(route('catalog.report', ['question' => $new->question->public_id]))->assertNotFound();
    expect(QuestionRevision::query()->findOrFail($new->id)->validity)->toBe('valid');
    expect($old->question->fresh()->content_state_version)->toBe(4);
});

it('reaplica uma retirada anterior ao restore, de forma idempotente', function (): void {
    Storage::fake('privacy');
    $revision = catalogDraft('Questão visível no backup antigo');
    publishCatalogDraft($revision);
    $question = $revision->question->fresh();

    $file = 'withdrawal-ledger/'.$question->public_id.'.json';
    Storage::disk('privacy')->put($file, json_encode([
        'version' => 2, 'question_id' => $question->public_id, 'withdrawn_at' => now()->toIso8601String(),
    ], JSON_THROW_ON_ERROR));
    $this->artisan('questions:reapply-withdrawals', ['--force' => true])->assertSuccessful();
    $this->artisan('questions:reapply-withdrawals', ['--force' => true])->assertSuccessful();
    $this->assertDatabaseCount('question_withdrawal_replays', 1);
    $this->get(route('catalog.index'))->assertOk()->assertDontSeeText($revision->stem_md);
    expect($question->fresh()->content_state_version)->toBe($question->content_state_version + 1);
});

it('não publica no disco uma retirada revertida e rejeita registros legados sem confirmação', function (): void {
    Storage::fake('privacy');
    $revision = catalogDraft('Questão de auditoria do registro de retirada');
    publishCatalogDraft($revision);
    $revision->refresh();
    $id = $revision->question->public_id;
    $path = "withdrawal-ledger/$id.json";

    expect(fn () => DB::transaction(function () use ($revision): void {
        app(RestrictQuestionRevision::class)->handle(catalogActor(UserRole::Admin), $revision, 'Retirada revertida.', true);
        throw new RuntimeException('Simula falha antes da confirmação da transação externa.');
    }))->toThrow(RuntimeException::class);

    $this->assertDatabaseMissing('recovery_ledger', ['kind' => 'question', 'subject_id' => $id]);
    Storage::disk('privacy')->assertMissing($path);
    expect($revision->question->fresh()->visibility)->toBe('active');

    Storage::disk('privacy')->put($path, json_encode(['question_id' => $id, 'withdrawn_at' => now()->toIso8601String()], JSON_THROW_ON_ERROR));
    expect(fn () => Artisan::call('questions:reapply-withdrawals', ['--force' => true]))
        ->toThrow(RuntimeException::class, 'anterior à confirmação');
    expect($revision->question->fresh()->visibility)->toBe('active');
});
