<?php

use App\Actions\Practice\PracticeItem;
use App\Actions\Privacy\AccountPrivacy;
use App\Jobs\ExportStudyData;
use App\Models\DataExport;
use App\Models\StudySession;
use App\Models\User;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('privacy');
    Queue::fake();
});

it('exige senha recente e entrega exportação privada do dono sem segredos', function (): void {
    $owner = User::factory()->create();
    $this->actingAs($owner)->get(route('privacy.index'))->assertRedirect(route('password.confirm'));
    $this->withSession(['auth.password_confirmed_at' => time()])->post(route('privacy.export'))->assertRedirect(route('privacy.index'));
    $export = DataExport::query()->sole();
    Queue::assertPushed(ExportStudyData::class, fn (ExportStudyData $job): bool => $job->exportId === $export->id);
    (new ExportStudyData($export->id))->handle();

    $this->assertDatabaseHas('data_exports', ['id' => $export->id, 'status' => 'ready']);
    $document = json_decode((string) Storage::disk('privacy')->get($export->file()), true, flags: JSON_THROW_ON_ERROR);
    expect($document['account']['email'])->toBe($owner->email)->and($document['account'])->not->toHaveKey('password');

    $this->get(route('privacy.download', $export->public_id))->assertOk()->assertDownload('questions-dados.json');
    $this->actingAs(User::factory()->create())->get(route('privacy.download', $export->public_id))->assertNotFound();
    $this->actingAs($owner);
    $export->forceFill(['expires_at' => now()->subMinute()])->save();
    $this->get(route('privacy.download', $export->public_id))->assertNotFound();
});

it('revoga arquivos e sessões, elimina dados de estudo, e reaplica o registro após restauração', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    publishCatalogDraft(catalogDraft('Questão descartável de privacidade'));
    $owner = User::factory()->create()->refresh();
    $this->actingAs($owner)->post(route('practice.start'))->assertRedirect();
    $session = StudySession::query()->sole();
    app(PracticeItem::class)->submit(practiceActor($owner), $session->public_id, 1, (string) Str::uuid(), 'unknown', null);
    $this->assertDatabaseCount('attempts', 1);

    $this->withSession(['auth.password_confirmed_at' => time()])->post(route('privacy.export'))->assertRedirect();
    $export = DataExport::query()->sole();
    (new ExportStudyData($export->id))->handle();
    $document = json_decode((string) Storage::disk('privacy')->get($export->file()), true, flags: JSON_THROW_ON_ERROR);
    expect($document['attempts'][0])->toMatchArray([
        'question_id' => $session->items()->sole()->revision->question->public_id, 'revision_no' => 1, 'kind' => 'unknown',
    ])->not->toHaveKey('export_cursor');
    $this->post(route('privacy.erase'), ['confirmed' => '1'])->assertRedirect(route('home'));
    $this->assertGuest();
    $this->assertDatabaseHas('users', ['id' => $owner->id, 'account_status' => 'deletion_pending']);
    $this->assertDatabaseHas('data_exports', ['id' => $export->id, 'status' => 'revoked']);
    Storage::disk('privacy')->assertExists('erasure-ledger/'.$owner->privacy_key.'.json');
    $this->actingAs($owner->fresh())->get(route('privacy.download', $export->public_id))->assertForbidden();

    app(AccountPrivacy::class)->erase($owner->privacy_key);
    $this->assertDatabaseMissing('users', ['id' => $owner->id]);
    $this->assertDatabaseCount('attempts', 0);
    $this->assertDatabaseCount('review_cards', 0);
    Storage::disk('privacy')->assertMissing($export->file());
    Storage::disk('privacy')->assertExists('erasure-ledger/'.$owner->privacy_key.'.json');

    $restored = User::factory()->create(['privacy_key' => $owner->privacy_key]);
    DB::table('privacy_erasures')->where('privacy_key', $owner->privacy_key)->delete();
    $this->artisan('questions:reapply-erasures', ['--force' => true])->assertSuccessful();
    $this->assertDatabaseMissing('users', ['id' => $restored->id]);
});

it('marca falhas definitivas de exportação e aceita que o dono peça outro arquivo', function (): void {
    $owner = User::factory()->create();
    $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);
    $this->post(route('privacy.export'))->assertRedirect();
    $failed = DataExport::query()->sole();
    (new ExportStudyData($failed->id))->failed();
    $this->get(route('privacy.index'))->assertOk()->assertSeeText('A exportação falhou.');
    $this->get(route('privacy.download', $failed->public_id))->assertNotFound();

    $this->post(route('privacy.export'))->assertRedirect();
    $replacement = DataExport::query()->where('status', 'pending')->sole();
    expect($replacement->id)->not->toBe($failed->id);
    DB::table('data_exports')->where('id', $replacement->id)->update(['created_at' => now()->subMinutes(30)]);
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    Queue::assertPushed(ExportStudyData::class, fn (ExportStudyData $job): bool => $job->exportId === $replacement->id);
    Queue::assertPushed(ExportStudyData::class, 3);
});
