<?php

use App\Actions\Editorial\StoreEditorialMedia;
use App\Enums\UserRole;
use App\Models\QuestionRevision;
use App\Models\User;
use Database\Seeders\EditorialLaboratorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

it('rejeita ator ausente ou sem autorização antes de abrir o arquivo', function (): void {
    $author = User::query()->where('role', UserRole::Author->value)->sole();
    $this->artisan('questions:import', ['path' => 'inexistente'])->expectsOutputToContain('ator_explicito_invalido')->assertFailed();
    $this->artisan('questions:import', ['path' => 'inexistente', '--actor' => $author->id])
        ->expectsOutputToContain('ator_sem_permissao')->assertFailed();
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
