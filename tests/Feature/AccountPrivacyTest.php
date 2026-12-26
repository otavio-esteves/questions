<?php

use App\Actions\Exam\ExamSession;
use App\Actions\Practice\PracticeItem;
use App\Actions\Practice\StartStudySession;
use App\Actions\Privacy\AccountPrivacy;
use App\Enums\UserRole;
use App\Jobs\ExportStudyData;
use App\Jobs\PurgeStudyAccount;
use App\Models\DataExport;
use App\Models\QuestionReport;
use App\Models\StudySession;
use App\Models\User;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('privacy');
    Queue::fake();
});

it('isola falhas de sincronização e avança após cem registros bloqueados', function (bool $drain): void {
    $disk = Storage::disk('privacy');
    $ids = array_map(fn () => (string) Str::uuid(), range(1, 102));
    foreach ($ids as $index => $id) {
        DB::table('recovery_ledger')->insert([
            'kind' => 'erasure', 'subject_id' => $id, 'decided_at' => now()->subMinutes(120 - $index),
        ]);
    }
    $interrupted = $this->createMock(Filesystem::class);
    $interrupted->method('put')->willReturnCallback(fn ($path, $data) => $disk->put($path, $data));
    $interrupted->method('move')->willReturnCallback(fn ($path, $to) => $to === "erasure-ledger/$ids[101].json" && $disk->move($path, $to));
    $interrupted->method('delete')->willReturnCallback(fn ($path) => $disk->delete($path));
    Storage::set('privacy', $interrupted);

    $this->artisan('questions:sync-recovery-ledger', ['--drain' => $drain])->assertFailed();
    if (! $drain) {
        $this->artisan('questions:sync-recovery-ledger')->assertFailed();
        $this->artisan('questions:sync-recovery-ledger')->assertSuccessful();
    }
    $disk->assertExists("erasure-ledger/$ids[101].json");
    $disk->assertMissing("erasure-ledger/$ids[0].json");
    expect(DB::table('recovery_ledger')->whereNull('mirrored_at')->whereNotNull('retry_at')->count())->toBe(101);
    Storage::set('privacy', $disk);
    $this->artisan('questions:sync-recovery-ledger', ['--drain' => true])->assertSuccessful();
    expect(DB::table('recovery_ledger')->whereNull('mirrored_at')->count())->toBe(0);
    $disk->assertExists("erasure-ledger/$ids[0].json");
})->with([true, false]);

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
    $this->actingAs($owner)->post(route('practice.start'), ['count' => 1])->assertRedirect();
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

it('retoma a exportação seguinte mesmo com cem despachos ainda pendentes', function (): void {
    $owner = User::factory()->create();
    DB::statement(<<<'SQL'
        insert into data_exports (user_id, public_id, created_at, expires_at)
        select ?, gen_random_uuid(), now() - interval '2 hours', now() + interval '22 hours'
        from generate_series(1, 101)
        SQL, [$owner->id]);
    $last = DataExport::query()->max('id');
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    Queue::assertPushed(ExportStudyData::class, 100);
    Queue::assertNotPushed(ExportStudyData::class, fn (ExportStudyData $job) => $job->exportId === $last);

    $this->travel(1)->hour();
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    Queue::assertPushed(ExportStudyData::class, fn (ExportStudyData $job) => $job->exportId === $last);
    $this->assertDatabaseHas('data_exports', ['id' => $last, 'status' => 'pending']);

    app(AccountPrivacy::class)->requestErasure($owner);
    (new ExportStudyData($last))->handle();
    $this->assertDatabaseHas('data_exports', ['id' => $last, 'status' => 'revoked']);
    Storage::disk('privacy')->assertMissing(DataExport::query()->findOrFail($last)->file());
});

it('continua o lote após falha no despacho e recupera o pedido quando a reserva vence', function (): void {
    foreach (range(1, 2) as $index) {
        app(AccountPrivacy::class)->requestExport(User::factory()->create());
    }
    DB::table('data_exports')->update(['created_at' => now()->subHour()]);
    $first = DataExport::query()->min('id');
    Queue::fake()->beforePushing(function (ExportStudyData $job) use ($first): void {
        if ($job->exportId === $first) {
            throw new RuntimeException('Falha simulada');
        }
    });
    $this->artisan('questions:resume-privacy')->assertFailed();
    Queue::assertPushed(ExportStudyData::class, 1);
    Queue::assertNotPushed(ExportStudyData::class, fn (ExportStudyData $job) => $job->exportId === $first);
    Queue::fake();
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    Queue::assertNothingPushed();
    $this->travel(61)->minutes();
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    Queue::assertPushed(ExportStudyData::class, fn (ExportStudyData $job) => $job->exportId === $first);
});

it('continua o expurgo quando um arquivo falha e o remove na execução seguinte', function (): void {
    $owner = User::factory()->create();
    $expired = collect(range(1, 2))->map(function () use ($owner): DataExport {
        $export = new DataExport;
        $export->forceFill([
            'public_id' => (string) Str::uuid(), 'user_id' => $owner->id, 'status' => 'ready',
            'created_at' => now()->subDays(2), 'expires_at' => now()->subDay(),
        ])->save();

        return $export;
    });
    [$first, $second] = $expired->all();
    $guest = DB::table('guest_actors')->insertGetId(['secret_hash' => hash('sha256', 'visitante-expirado'), 'expires_at' => now()->subDay()]);
    $disk = Storage::disk('privacy');
    $disk->put($first->file(), '{}');
    $disk->put($second->file(), '{}');
    $interrupted = $this->createMock(Filesystem::class);
    $interrupted->expects($this->exactly(2))->method('delete')
        ->willReturnCallback(fn (string $path): bool => $path !== $first->file() && $disk->delete($path));
    Storage::set('privacy', $interrupted);

    $this->artisan('questions:resume-privacy')->expectsOutput('Falhas na limpeza de exportações neste lote: 1.')->assertFailed();
    $this->assertDatabaseHas('data_exports', ['id' => $first->id]);
    $this->assertDatabaseMissing('data_exports', ['id' => $second->id]);
    $this->assertDatabaseMissing('guest_actors', ['id' => $guest]);
    expect($disk->exists($first->file()))->toBeTrue()->and($disk->exists($second->file()))->toBeFalse();

    Storage::set('privacy', $disk);
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    $disk->assertExists($first->file());
    $this->travel(61)->minutes();
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    $this->assertDatabaseMissing('data_exports', ['id' => $first->id]);
    expect($disk->exists($first->file()))->toBeFalse();
});

it('faz a limpeza avançar mesmo com cem falhas persistentes de armazenamento', function (): void {
    $owner = User::factory()->create();
    DB::table('data_exports')->insert(array_map(fn (int $number): array => [
        'public_id' => (string) Str::uuid(), 'user_id' => $owner->id, 'status' => 'ready',
        'created_at' => now()->subDays(2), 'expires_at' => now()->subDay(),
    ], range(1, 101)));
    $last = DataExport::query()->latest('id')->firstOrFail();
    $disk = Storage::disk('privacy');
    $disk->put($last->file(), '{}');
    $interrupted = $this->createMock(Filesystem::class);
    $interrupted->expects($this->exactly(101))->method('delete')
        ->willReturnCallback(fn (string $path): bool => $path === $last->file() && $disk->delete($path));
    Storage::set('privacy', $interrupted);

    $this->artisan('questions:resume-privacy')->expectsOutput('Falhas na limpeza de exportações neste lote: 100.')->assertFailed();
    $this->assertDatabaseHas('data_exports', ['id' => $last->id, 'cleanup_retry_at' => null]);
    expect(DataExport::query()->where('cleanup_retry_at', '>', now())->count())->toBe(100);
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    $disk->assertMissing($last->file());
    $this->assertDatabaseMissing('data_exports', ['id' => $last->id]);
    $this->assertDatabaseCount('data_exports', 100);
});

it('inclui simulado ativo e concluído do titular e permite substituir um arquivo anterior', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $revision = catalogDraft('Questão de simulado para exportação');
    publishCatalogDraft($revision);
    $owner = User::factory()->create();
    $actor = practiceActor($owner);
    $starter = app(StartStudySession::class);
    $exam = app(ExamSession::class);
    $active = $starter->handle($actor, ['count' => 1, 'q' => 'exportação'], 'exam');
    $completed = $starter->handle($actor, ['count' => 1], 'exam');
    $other = $starter->handle(practiceActor(User::factory()->create()), ['count' => 1], 'exam');
    $option = $revision->options()->where('is_correct', true)->sole();
    expect($exam->save($actor, $active->public_id, 1, 0, $option->public_id, true, (string) Str::uuid()))->toBe('saved')
        ->and($exam->finalize($actor, $completed->public_id, true))->toBe('result');

    $legacy = new DataExport;
    $legacy->forceFill([
        'user_id' => $owner->id, 'public_id' => (string) Str::uuid(), 'status' => 'ready',
        'created_at' => now(), 'expires_at' => now()->addHour(),
    ])->save();
    Storage::disk('privacy')->put($legacy->file(), '{}');
    $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('privacy.index'))->assertSeeText('Arquivo em formato anterior.');
    $this->get(route('privacy.download', $legacy->public_id))->assertOk();
    $this->post(route('privacy.export'))->assertRedirect();
    $this->post(route('privacy.export'))->assertRedirect();
    $export = DataExport::query()->where('status', 'pending')->sole();
    Queue::assertPushed(ExportStudyData::class, 1);
    (new ExportStudyData($export->id))->handle();
    $this->post(route('privacy.export'))->assertRedirect();
    $this->assertDatabaseCount('data_exports', 2);

    $json = (string) Storage::disk('privacy')->get($export->file());
    $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    expect($data['format_version'])->toBe(2)
        ->and(array_column($data['study_sessions'], 'public_id'))->toBe([$active->public_id, $completed->public_id])
        ->and($data['study_sessions'][0]['filters'])->toBe(['q' => 'exportação'])
        ->and($data['session_items'][0])->toMatchArray([
            'session_id' => $active->public_id, 'selected_option_id' => $option->public_id, 'marked' => true,
        ])
        ->and($data['exam_results'])->toHaveCount(1)
        ->and($data['exam_results'][0])->toMatchArray(['session_id' => $completed->public_id, 'blank' => 1])
        ->and($data['attempts'][0])->toMatchArray(['session_id' => $completed->public_id, 'position' => 1, 'kind' => 'blank'])
        ->and($json)->not->toContain($other->public_id, 'MARCADOR_PRIVADO_EXPLICACAO', 'MARCADOR_PRIVADO_DIREITOS', 'is_correct', 'export_cursor');
});

it('revoga sessão, token de redefinição e MFA já na confirmação da exclusão', function (): void {
    Notification::fake();
    $owner = User::factory()->create()->refresh();
    $owner->forceFill([
        'remember_token' => Str::random(60), 'two_factor_secret' => encrypt('segredo-ficticio'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-ficticio'], JSON_THROW_ON_ERROR)),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $token = Password::broker()->createToken($owner);
    DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('privacy.erase'), ['confirmed' => '1'])->assertRedirect(route('home'));
    $this->assertGuest();
    $this->assertDatabaseHas('users', [
        'id' => $owner->id, 'remember_token' => null, 'two_factor_secret' => null,
        'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
    ]);
    $this->assertDatabaseMissing('sessions', ['user_id' => $owner->id]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $owner->email]);

    $this->post(route('password.email'), ['email' => $owner->email])->assertSessionHas('status', __('passwords.sent'));
    $this->post(route('password.update'), [
        'email' => $owner->email, 'token' => $token,
        'password' => 'uma-senha-ficticia-nova', 'password_confirmation' => 'uma-senha-ficticia-nova',
    ])->assertSessionHasErrors('email');
    Notification::assertNothingSent();
    $this->withSession(['login.id' => $owner->id])->post(route('two-factor.login.store'), ['recovery_code' => 'codigo-ficticio'])
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

it('exporta apenas a denúncia do dono e limita seu texto a trinta dias depois da confirmação', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $draft = catalogDraft('Questão com denúncia e exclusão');
    publishCatalogDraft($draft);
    $owner = User::factory()->create()->refresh();
    $other = User::factory()->create();
    $route = route('catalog.report.store', $draft->question->public_id);
    $payload = ['revision' => 1, 'category' => 'ambiguity', 'description' => 'SENTINELA_DONO'];
    $this->actingAs($owner)->post($route, $payload)->assertRedirect();
    $this->actingAs($other)->post($route, array_replace($payload, ['description' => 'SENTINELA_TERCEIRO']))->assertRedirect();
    $report = QuestionReport::query()->where('reporter_id', $owner->id)->sole();

    $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])->post(route('privacy.export'))->assertRedirect();
    $export = DataExport::query()->sole();
    (new ExportStudyData($export->id))->handle();
    $data = json_decode((string) Storage::disk('privacy')->get($export->file()), true, flags: JSON_THROW_ON_ERROR);
    expect(array_column($data['reports'], 'description'))->toBe(['SENTINELA_DONO']);

    $this->freezeSecond();
    $deadline = now()->addDays(30);
    $this->post(route('privacy.erase'), ['confirmed' => '1'])->assertRedirect(route('home'));
    app(AccountPrivacy::class)->erase($owner->privacy_key);
    expect($report->fresh()->reporter_id)->toBeNull()
        ->and($report->fresh()->description_expires_at->equalTo($deadline))->toBeTrue();
    $reviewer = catalogActor(UserRole::Reviewer);
    $this->actingAs($other)->delete(route('editorial.reports.redact', $report))->assertForbidden();
    $this->actingAs($reviewer)->get(route('editorial.reports'))->assertOk()->assertSeeText('SENTINELA_DONO');

    $this->travelTo($deadline);
    $this->get(route('editorial.reports'))->assertOk()->assertDontSeeText('SENTINELA_DONO')->assertSeeText('SENTINELA_TERCEIRO');
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    $this->assertDatabaseHas('question_reports', ['id' => $report->id, 'description' => '', 'category' => 'ambiguity', 'status' => 'open']);
});

it('permite remover cedo o texto pessoal e reaplica a remoção mesmo após restaurar versão anterior', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $draft = catalogDraft('Questão com denúncia a revisar');
    publishCatalogDraft($draft);
    $this->post(route('catalog.report.store', $draft->question->public_id), [
        'revision' => 1, 'category' => 'rights', 'description' => 'SENTINELA_REMOCAO_ANTECIPADA',
    ])->assertRedirect();
    $report = QuestionReport::query()->sole();
    $this->actingAs(catalogActor(UserRole::Reviewer))->delete(route('editorial.reports.redact', $report))->assertRedirect();
    $this->get(route('editorial.reports'))->assertOk()->assertDontSeeText('SENTINELA_REMOCAO_ANTECIPADA');
    Storage::disk('privacy')->assertExists('report-redaction-ledger/'.$report->privacy_id.'.json');

    DB::table('question_reports')->where('id', $report->id)->update(['description' => 'SENTINELA_REMOCAO_ANTECIPADA']);
    $this->artisan('questions:reapply-erasures', ['--force' => true])->assertSuccessful();
    $this->assertDatabaseHas('question_reports', ['id' => $report->id, 'description' => '', 'category' => 'rights']);
});

it('retoma a exclusão interrompida mesmo quando o arquivo já foi removido', function (): void {
    $owner = User::factory()->create()->refresh();
    $privacy = app(AccountPrivacy::class);
    $privacy->requestExport($owner);
    $export = DataExport::query()->sole();
    (new ExportStudyData($export->id))->handle();
    $privacy->requestErasure($owner);
    DB::statement('alter table privacy_erasures add constraint simulated_purge_failure check (finished_at is null)');

    expect(fn () => $privacy->erase($owner->privacy_key))->toThrow(QueryException::class);
    Storage::disk('privacy')->assertMissing($export->file());
    $this->assertDatabaseHas('users', ['id' => $owner->id, 'account_status' => 'deletion_pending']);
    $this->assertDatabaseHas('data_exports', ['id' => $export->id, 'status' => 'revoked']);
    $this->assertDatabaseHas('privacy_erasures', ['privacy_key' => $owner->privacy_key, 'finished_at' => null]);

    DB::statement('alter table privacy_erasures drop constraint simulated_purge_failure');
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    Queue::assertPushed(PurgeStudyAccount::class, 2);
    $privacy->erase($owner->privacy_key);
    $finished = DB::table('privacy_erasures')->where('privacy_key', $owner->privacy_key)->value('finished_at');
    $this->travel(1)->hour();
    $privacy->erase($owner->privacy_key);

    $this->assertDatabaseMissing('users', ['id' => $owner->id]);
    $this->assertDatabaseMissing('data_exports', ['id' => $export->id]);
    expect($finished)->not->toBeNull();
    $this->assertDatabaseHas('privacy_erasures', ['privacy_key' => $owner->privacy_key, 'finished_at' => $finished]);
});

it('retoma a próxima exclusão enquanto cem pedidos pendentes aguardam nova tentativa', function (): void {
    DB::statement(<<<'SQL'
        insert into privacy_erasures (privacy_key, requested_at)
        select gen_random_uuid(), now() - n * interval '1 day' from generate_series(1, 100) as n
        SQL);
    $owner = User::factory()->create()->refresh();
    $privacy = app(AccountPrivacy::class);
    $privacy->requestErasure($owner);
    Queue::fake();

    $this->artisan('questions:resume-privacy')->assertSuccessful();
    Queue::assertPushed(PurgeStudyAccount::class, 100);
    Queue::assertNotPushed(PurgeStudyAccount::class, fn (PurgeStudyAccount $job): bool => $job->key === $owner->privacy_key);

    $this->artisan('questions:resume-privacy')->assertSuccessful();
    Queue::assertPushed(PurgeStudyAccount::class, 101);
    Queue::assertPushed(PurgeStudyAccount::class, fn (PurgeStudyAccount $job): bool => $job->key === $owner->privacy_key);
    $privacy->erase($owner->privacy_key);
    $this->assertDatabaseMissing('users', ['id' => $owner->id]);

    $this->travel(61)->minutes();
    $this->artisan('questions:resume-privacy')->assertSuccessful();
    Queue::assertPushed(PurgeStudyAccount::class, 201);
    $this->assertDatabaseHas('privacy_erasures', ['privacy_key' => $owner->privacy_key, 'retry_at' => null]);
});

it('elimina estudo e preferências da conta cuja autoria precisa continuar no histórico editorial', function (): void {
    $this->seed(EditorialLaboratorySeeder::class);
    $draft = catalogDraft('Questão com autoria preservada');
    publishCatalogDraft($draft);
    $author = catalogActor(UserRole::Author);
    $author->forceFill(['timezone' => 'America/Manaus'])->save();
    $this->actingAs($author)->post(route('practice.start'), ['count' => 1])->assertRedirect();
    $session = StudySession::query()->sole();
    app(PracticeItem::class)->submit(practiceActor($author), $session->public_id, 1, (string) Str::uuid(), 'unknown', null);

    $privacy = app(AccountPrivacy::class);
    $privacy->requestErasure($author);
    $privacy->erase($author->privacy_key);

    $this->assertDatabaseHas('question_revisions', ['id' => $draft->id, 'author_id' => $author->id, 'status' => 'published']);
    $this->assertDatabaseHas('users', ['id' => $author->id, 'account_status' => 'deleted', 'timezone' => 'America/Sao_Paulo']);
    $this->assertDatabaseMissing('users', ['email' => $author->email]);
    $this->assertDatabaseMissing('study_sessions', ['id' => $session->id]);
    $this->assertDatabaseCount('attempts', 0);
    $this->assertDatabaseCount('review_events', 0);
});
