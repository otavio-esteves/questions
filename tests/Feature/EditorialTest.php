<?php

use App\Actions\Editorial\ManageQuestionReview;
use App\Actions\Editorial\PublishQuestionRevision;
use App\Editorial\EditorialRevision;
use App\Enums\UserRole;
use App\Models\LearningObjective;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\User;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(EditorialLaboratorySeeder::class);
});

function editorialActor(UserRole $role): User
{
    return User::query()->where('email', $role->value.'@editorial.example.test')->firstOrFail();
}

/** @return array<string, mixed> */
function editorialDraft(): array
{
    return [
        'objective_id' => LearningObjective::query()->where('key', 'multiplos-de-quatro')->sole()->id,
        'difficulty' => 'easy',
        'stem' => 'Qual destas alternativas é um **múltiplo de quatro**?',
        'explanation' => 'Doze é o produto de quatro por três.',
        'options' => [
            ['text' => 'Doze', 'explanation' => 'Quatro vezes três é doze.'],
            ['text' => 'Dez', 'explanation' => 'A divisão por quatro tem resto dois.'],
        ],
        'correct' => 0,
        'reference_title' => 'Derivação autocontida',
        'reference_locator' => 'Divisão inteira por quatro, com o cálculo demonstrado na explicação.',
        'license_code' => 'permission-specific',
        'rights_evidence' => 'Evidência fictícia sem efeito fora deste teste.',
        'attribution' => 'Fixture editorial fictícia',
    ];
}

/** @return array<string, mixed> */
function editorialApproval(QuestionRevision $revision): array
{
    return [
        'verdict' => 'approved',
        'reviewed_hash' => $revision->content_hash,
        'checklist' => array_fill_keys(array_keys(ManageQuestionReview::CHECKLIST), true),
    ];
}

it('rejeita alternativas repetidas no campo original ao criar e editar o rascunho', function (string $duplicate): void {
    $this->actingAs(editorialActor(UserRole::Author));
    $data = editorialDraft();
    $data['options'][0]['text'] = 'Café quente';
    $this->post(route('editorial.store'), $data)->assertSessionHasNoErrors();
    $revision = QuestionRevision::query()->sole();

    $data['options'][] = ['text' => '', 'explanation' => ''];
    $data['options'][] = ['text' => $duplicate, 'explanation' => 'Outra explicação.'];
    $this->postJson(route('editorial.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('options.3.text');
    $this->putJson(route('editorial.update', $revision), $data + ['draft_version' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('options.3.text');
    $this->assertDatabaseCount('question_revisions', 1);
    $this->assertDatabaseCount('options', 2);
    expect($revision->fresh()->draft_version)->toBe(1);
})->with(['Café quente', 'CAFÉ QUENTE', "Café  \tquente", "Cafe\u{0301} quente"]);

it('bloqueia o envio, o parecer e a publicação de revisões antigas com alternativas repetidas', function (): void {
    $this->actingAs(editorialActor(UserRole::Author))->post(route('editorial.store'), editorialDraft())->assertSessionHasNoErrors();
    $revision = QuestionRevision::query()->sole();
    $revision->options()->where('position', 2)->update(['text_md' => 'DOZE']);
    $revision->forceFill(['content_hash' => EditorialRevision::hash($revision)])->save();
    $this->postJson(route('editorial.submit', $revision), ['draft_version' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('options.1.text');
    $revision->forceFill(['status' => 'in_review'])->save();
    $this->actingAs(editorialActor(UserRole::Reviewer))->postJson(route('editorial.review', $revision), editorialApproval($revision))
        ->assertUnprocessable()->assertJsonValidationErrors('options.1.text');
    $this->assertDatabaseEmpty('revision_reviews');
    $admin = editorialActor(UserRole::Admin);
    $revision->forceFill(['author_id' => $admin->id, 'author_identity' => $admin->editorial_identity, 'status' => 'draft'])->save();
    expect(fn () => app(PublishQuestionRevision::class)->direct($admin, $revision, $revision->content_hash))
        ->toThrow(ValidationException::class);
    expect($revision->fresh()->status)->toBe('draft')
        ->and($revision->question->current_revision_id)->toBeNull();
});

it('publica a primeira revisão após aprovação independente e preserva o conteúdo publicado', function () {
    $author = editorialActor(UserRole::Author);
    $reviewer = editorialActor(UserRole::Reviewer);
    $admin = editorialActor(UserRole::Admin);

    $this->actingAs($author)->get(route('editorial.create'))->assertOk()->assertSeeText('Reconhecer um múltiplo de quatro.');
    $this->post(route('editorial.store'), editorialDraft())->assertSessionHasNoErrors();
    $revision = QuestionRevision::query()->sole();
    $originalOption = $revision->options()->firstOrFail()->public_id;

    $this->get(route('editorial.show', $revision))->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('<strong>múltiplo de quatro</strong>', false);

    $this->post(route('editorial.submit', $revision), ['draft_version' => 1])->assertRedirect(route('editorial.show', $revision));
    $this->actingAs($admin)->post(route('editorial.publish', $revision), editorialApproval($revision))->assertForbidden();
    $this->actingAs($reviewer)->get(route('editorial.show', $revision))->assertOk()->assertSeeText('Checklist de aprovação');
    $this->post(route('editorial.review', $revision), editorialApproval($revision))->assertRedirect(route('editorial.index'));
    $this->assertDatabaseHas('revision_reviews', ['reviewer_id' => $reviewer->id, 'reviewed_hash' => $revision->content_hash]);

    $this->actingAs($admin)->post(route('editorial.publish', $revision), editorialApproval($revision))->assertRedirect(route('editorial.show', $revision));
    $this->post(route('editorial.publish', $revision), editorialApproval($revision))->assertRedirect(route('editorial.show', $revision));

    expect($revision->refresh()->status)->toBe('published')
        ->and($revision->question->current_revision_id)->toBe($revision->id)
        ->and($revision->learning_generation)->toBe(1)
        ->and($revision->options()->firstOrFail()->public_id)->toBe($originalOption);
    $this->assertDatabaseCount('revision_events', 4);

    expect(fn () => DB::transaction(fn () => $revision->options()->update(['text_md' => 'Alterado'])))
        ->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => $revision->forceFill(['stem_md' => 'Alterado'])->save()))
        ->toThrow(QueryException::class);

    $this->actingAs($author)->put(route('editorial.update', $revision), editorialDraft() + ['draft_version' => 1])->assertConflict();
    $this->get(route('home'))->assertDontSeeText('Doze é o produto de quatro por três.');
});

it('bloqueia prévias a estudantes e rejeita o parecer de uma segunda conta da mesma pessoa', function () {
    $author = editorialActor(UserRole::Author);
    $reviewer = editorialActor(UserRole::Reviewer);
    $reviewer->forceFill(['editorial_identity' => $author->editorial_identity])->save();

    $this->actingAs($author)->post(route('editorial.store'), editorialDraft());
    $revision = QuestionRevision::query()->sole();
    $this->post(route('editorial.submit', $revision), ['draft_version' => 1]);

    $this->actingAs(User::factory()->create())->get(route('editorial.show', $revision))->assertForbidden();
    $this->actingAs($reviewer)->post(route('editorial.review', $revision), editorialApproval($revision))->assertForbidden();
    $this->assertDatabaseEmpty('revision_reviews');

    $this->app->instance('env', 'production');
    $this->actingAs($author)->get(route('editorial.index'))->assertNotFound();
});

it('rejeita aprovação incompleta, hash de outra revisão e direitos pendentes', function () {
    $this->actingAs(editorialActor(UserRole::Author))
        ->post(route('editorial.store'), array_replace(editorialDraft(), ['license_code' => 'pending']));
    $revision = QuestionRevision::query()->sole();
    $this->post(route('editorial.submit', $revision), ['draft_version' => 1]);
    $this->actingAs(editorialActor(UserRole::Reviewer));

    $this->postJson(route('editorial.review', $revision), array_replace(editorialApproval($revision), ['checklist' => []]))
        ->assertUnprocessable()->assertJsonValidationErrors('checklist.rights');
    $this->postJson(route('editorial.review', $revision), array_replace(editorialApproval($revision), ['reviewed_hash' => str_repeat('0', 64)]))
        ->assertConflict();
    $this->postJson(route('editorial.review', $revision), editorialApproval($revision))
        ->assertUnprocessable()->assertJsonValidationErrors('editorial');

    expect($revision->refresh()->status)->toBe('in_review');
    $this->assertDatabaseEmpty('revision_reviews');
});

it('invalida a aprovação ao editar e protege contra edição com versão antiga', function () {
    $author = editorialActor(UserRole::Author);
    $reviewer = editorialActor(UserRole::Reviewer);

    $this->actingAs($author)->post(route('editorial.store'), editorialDraft());
    $revision = QuestionRevision::query()->sole();
    $this->post(route('editorial.submit', $revision), ['draft_version' => 1]);
    $this->actingAs($reviewer)->post(route('editorial.review', $revision), editorialApproval($revision))->assertRedirect();

    $originalHash = $revision->content_hash;
    $optionId = $revision->options()->firstOrFail()->public_id;
    $this->actingAs($author)->put(route('editorial.update', $revision), array_replace(editorialDraft(), [
        'draft_version' => 1,
        'stem' => 'Qual número é divisível por quatro?',
    ]))->assertSessionHasNoErrors();

    expect($revision->refresh()->status)->toBe('draft')
        ->and($revision->draft_version)->toBe(2)
        ->and($revision->content_hash)->not->toBe($originalHash)
        ->and($revision->options()->firstOrFail()->public_id)->toBe($optionId)
        ->and($revision->options()->where('is_correct', true)->count())->toBe(1);

    $this->put(route('editorial.update', $revision), editorialDraft() + ['draft_version' => 1])->assertConflict();
    $this->post(route('editorial.submit', $revision), ['draft_version' => 2])->assertRedirect();
    $this->actingAs($reviewer)->post(route('editorial.review', $revision), [
        'verdict' => 'rejected',
        'reviewed_hash' => $revision->content_hash,
        'reason' => 'Explicitar as premissas do enunciado.',
    ])->assertRedirect();

    expect($revision->refresh()->status)->toBe('rejected');
    $this->actingAs($author)->get(route('editorial.show', $revision))->assertSeeText('Explicitar as premissas do enunciado.');
});

it('limita o preview a Markdown seguro em uma rota privada', function () {
    $this->actingAs(editorialActor(UserRole::Author))->post(route('editorial.store'), array_replace(editorialDraft(), [
        'stem' => 'Veja **este texto**, [padrão](https://example.test), [externo](http://example.test) e ![figura](https://images.example.test/a.png). <script>alert(1)</script>',
        'explanation' => 'Um [atalho](javascript:alert%281%29) pode aparecer no texto.',
    ]))->assertSessionHasNoErrors();

    $revision = QuestionRevision::query()->sole();
    $this->get(route('editorial.show', $revision))
        ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('<strong>este texto</strong>', false)
        ->assertSee('href="https://example.test"', false)
        ->assertSeeText('Imagem indisponível')
        ->assertDontSee('<script>', false)
        ->assertDontSee('href="javascript:', false)
        ->assertDontSee('href="http://example.test"', false)
        ->assertDontSee('images.example.test', false);
});

it('protege vínculos e cardinalidade com constraints PostgreSQL', function () {
    $this->actingAs(editorialActor(UserRole::Author))->post(route('editorial.store'), editorialDraft());
    $revision = QuestionRevision::query()->sole();
    $author = editorialActor(UserRole::Author);
    $this->actingAs($author)->post(route('editorial.store'), editorialDraft());
    $other = Question::query()->whereKeyNot($revision->question_id)->firstOrFail();

    expect(fn () => DB::transaction(fn () => $other->forceFill(['current_revision_id' => $revision->id])->save()))
        ->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => $revision->question->forceFill(['current_revision_id' => $revision->id])->save()))
        ->toThrow(QueryException::class);
    expect(fn () => DB::transaction(fn () => $revision->options()->update(['is_correct' => true])))
        ->toThrow(QueryException::class);

    $area = DB::table('subjects')->where('kind', 'area')->value('id');
    expect(fn () => DB::transaction(fn () => DB::table('learning_objectives')->insert([
        'key' => 'invalido', 'topic_id' => $area, 'label' => 'Inválido',
    ])))->toThrow(QueryException::class);
});
