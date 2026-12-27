<?php

namespace App\Console\Commands;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Editorial\ImportQuestionBatch;
use App\Actions\Editorial\StoreEditorialMedia;
use App\Editorial\EditorialMedia;
use App\Editorial\EditorialRevision;
use App\Editorial\Import\CanonicalQuestionJson;
use App\Editorial\Import\ImportRejected;
use App\Editorial\Import\QuestionBatch;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

final class RestoreArchive extends Command
{
    private const BATCHES = [
        'cnh1.json', 'cnh2.json', 'cpnu.json', 'enem2020.json', 'enem2022.json', 'enem2023.json',
        'enem2024.json', 'enem2025.json', 'inss.json', 'oab.json', 'transito.json',
        'texto-v2.json', 'texto-v2-complemento.json', 'texto-v2-formatacao.json', 'acessibilidade-v2.json',
        'acessibilidade-v2-complemento.json', 'acessibilidade-v2-figuras.json',
    ];

    protected $signature = 'questions:restore-archive {--actor= : ID do administrador do laboratório} {--apply : Confirmar a importação no banco de testes}';

    protected $description = 'Confere e restaura a cópia pública do acervo no PostgreSQL descartável de testes';

    public function handle(ImportQuestionBatch $importer): int
    {
        $id = filter_var($this->option('actor'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (! app()->environment('testing') || DB::scalar('select current_database()') !== 'questions_test'
            || $id === false || ! ($actor = User::query()->find($id))
            || ! Gate::forUser($actor)->allows('import', QuestionRevision::class)) {
            $this->error('Use o laboratório de testes com um administrador verificado.');

            return self::FAILURE;
        }

        $apply = $this->option('apply') === true;
        $root = base_path('content/acervo');
        $level = DB::transactionLevel();
        try {
            $files = $this->verifyManifest($root);
            DB::beginTransaction();
            $actor = EditorialRevision::lockActor($actor);
            Gate::forUser($actor)->authorize('import', QuestionRevision::class);
            EditorialMedia::serializePublication();
            $counts = $this->restore($importer, $actor, $root, $files);
            // Os lotes seguintes dependem dos anteriores, inclusive durante a simulação.
            if ($apply) {
                DB::commit();
            } else {
                DB::rollBack();
            }
            $this->line(json_encode(['dry_run' => ! $apply] + $counts, JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (Throwable $error) {
            DB::rollBack($level);
            $this->error($error instanceof ImportRejected ? $error->codeName : 'A restauração do acervo falhou. Confira os dados e o banco de teste.');

            return self::FAILURE;
        }
    }

    /** @return list<string> */
    private function verifyManifest(string $root): array
    {
        $manifest = $root.'/SHA256SUMS';
        if (is_link($root) || is_link($root.'/media') || is_link($manifest) || ! is_file($manifest) || filesize($manifest) > 1024 * 1024) {
            throw new ImportRejected('manifesto_invalido');
        }
        $lines = file($manifest, FILE_IGNORE_NEW_LINES);
        if (! $lines || count($lines) > 2000) {
            throw new ImportRejected('manifesto_invalido');
        }
        $files = [];
        foreach ($lines as $line) {
            if (! preg_match('~^([a-f0-9]{64})  ([a-z0-9-]+\.json|media/[a-f0-9-]{36}\.png)$~D', $line, $match)) {
                throw new ImportRejected('manifesto_invalido');
            }
            $name = $match[2];
            $path = $root.'/'.$name;
            if (isset($files[$name]) || is_link($path) || ! is_file($path) || filesize($path) > 20 * 1024 * 1024
                || hash_file('sha256', $path) !== $match[1]) {
                throw new ImportRejected('arquivo_divergente');
            }
            $files[$name] = true;
        }

        return array_keys($files);
    }

    /** @param list<string> $files
     * @return array<string, int>
     */
    private function restore(ImportQuestionBatch $importer, User $actor, string $root, array $files): array
    {
        $batches = [];
        $credits = [];
        $images = [];
        foreach ($files as $file) {
            if (str_ends_with($file, '-tax.json')) {
                $this->taxonomy($root.'/'.$file);
            } elseif (str_ends_with($file, '-media.json')) {
                $map = CanonicalQuestionJson::read($root.'/'.$file);
                if (! is_object($map) || array_intersect_key($credits, (array) $map)) {
                    throw new ImportRejected('creditos_invalidos');
                }
                $credits += (array) $map;
            } elseif ($file === 'order.json') {
                if (json_decode((string) file_get_contents($root.'/'.$file), true, flags: JSON_THROW_ON_ERROR) !== ListEligibleQuestions::TYPE_TWO_ORDER) {
                    throw new ImportRejected('ordem_divergente');
                }
            } elseif (str_ends_with($file, '.png')) {
                $images[basename($file, '.png')] = true;
            } else {
                $batches[] = $file;
            }
        }
        if (array_diff(self::BATCHES, $batches) || array_diff($batches, self::BATCHES)
            || ! in_array('order.json', $files, true) || array_diff_key($credits, $images) || array_diff_key($images, $credits)) {
            throw new ImportRejected('acervo_incompleto');
        }

        $counts = ['publicada' => 0, 'sem_mudanca' => 0, 'midias' => count($images)];
        $used = [];
        foreach (self::BATCHES as $batch) {
            $entries = QuestionBatch::read($root.'/'.$batch);
            foreach ($entries as $entry) {
                $doc = $entry['document'];
                if ($doc->source->kind !== 'official_exam' || $doc->rights->license !== 'permission-specific' || blank($doc->rights->evidence)) {
                    throw new ImportRejected('direitos_incompativeis');
                }
                foreach ($doc->media_ids as $uuid) {
                    $credit = $credits[$uuid] ?? null;
                    if (! Str::isUuid($uuid) || ! is_string($credit) || blank($credit) || mb_strlen($credit) > 1000) {
                        throw new ImportRejected('creditos_invalidos');
                    }
                    if (! isset($used[$uuid])) {
                        $this->image($actor, $root.'/media/'.$uuid.'.png', $uuid, $doc->rights->evidence, $credit);
                    }
                    if (isset($used[$uuid]) && $used[$uuid] !== $doc->rights->evidence) {
                        throw new ImportRejected('direitos_incompativeis');
                    }
                    $used[$uuid] = $doc->rights->evidence;
                }
            }
            foreach ($importer->importEntries($actor, $entries, false, true, false) as $row) {
                $counts[$row['result']]++;
            }
            unset($entries);
        }
        if (count($used) !== count($images)) {
            throw new ImportRejected('midia_sem_vinculo');
        }

        return $counts;
    }

    private function taxonomy(string $path): void
    {
        $rows = CanonicalQuestionJson::read($path);
        if (! is_array($rows) || count($rows) > 1000 || $rows === []) {
            throw new ImportRejected('taxonomia_invalida');
        }
        foreach ($rows as $row) {
            $validated = Validator::make(['row' => $row], [
                'row' => 'required|array|list|size:4',
                'row.0' => 'required|array|list|size:3',
                'row.0.*' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D'],
                'row.1' => 'required|array|list|size:3',
                'row.1.*' => 'required|string|max:200',
                'row.2' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D'],
                'row.3' => 'required|string|max:500',
            ])->validate();
            [$slugs, $labels, $key, $purpose] = $validated['row'];
            $parent = $parentKind = null;
            foreach (['area', 'discipline', 'topic'] as $i => $kind) {
                $fields = ['slug' => $slugs[$i], 'kind' => $kind, 'parent_id' => $parent, 'parent_kind' => $parentKind, 'label' => $labels[$i]];
                DB::table('subjects')->insertOrIgnore($fields);
                $parent = DB::table('subjects')->where($fields)->value('id');
                if ($parent === null) {
                    throw new ImportRejected('taxonomia_divergente');
                }
                $parentKind = $kind;
            }
            $objective = ['key' => $key, 'label' => $purpose, 'topic_id' => $parent];
            DB::table('learning_objectives')->insertOrIgnore($objective);
            if (! DB::table('learning_objectives')->where($objective)->exists()) {
                throw new ImportRejected('objetivo_divergente');
            }
        }
    }

    private function image(User $actor, string $path, string $uuid, string $evidence, string $credit): void
    {
        $source = file_get_contents($path, length: 5 * 1024 * 1024 + 1);
        $size = is_string($source) ? @getimagesizefromstring($source) : false;
        if (! is_string($source) || $size === false || $size[2] !== IMAGETYPE_PNG) {
            throw new ImportRejected('midia_invalida');
        }
        $image = StoreEditorialMedia::encodeImage($source);
        $existing = DB::table('media_assets')->where('public_id', $uuid)->first(['owner_identity', 'sha256', 'attribution', 'license_code', 'rights_evidence']);
        if ($existing === null) {
            StoreEditorialMedia::insert($uuid, $actor, $image, 'permission-specific', $evidence, $credit);
        } elseif ($existing->owner_identity !== $actor->editorial_identity || $existing->sha256 !== $image['sha256']
            || $existing->attribution !== $credit || $existing->license_code !== 'permission-specific' || $existing->rights_evidence !== $evidence) {
            throw new ImportRejected('midia_divergente');
        }
    }
}
