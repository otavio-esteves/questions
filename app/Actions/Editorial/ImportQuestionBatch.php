<?php

namespace App\Actions\Editorial;

use App\Editorial\EditorialMedia;
use App\Editorial\EditorialRevision;
use App\Editorial\Import\CanonicalQuestionJson;
use App\Editorial\Import\ImportRejected;
use App\Editorial\Import\QuestionBatch;
use App\Models\LearningObjective;
use App\Models\Option;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use LogicException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * @phpstan-import-type Entry from QuestionBatch
 *
 * @phpstan-type ReportItem array{id: string, revision: int, sha256: string, result: string, duplicate_content: bool}
 */
final class ImportQuestionBatch
{
    public function __construct(private readonly EditorialMedia $media, private readonly PublishQuestionRevision $publisher) {}

    /** @return list<ReportItem> */
    public function handle(User $actor, string $path, bool $dryRun, bool $publish = false, bool $local = false): array
    {
        Gate::forUser($actor)->authorize('import', QuestionRevision::class);
        $entries = QuestionBatch::read($path);

        return $this->importEntries($actor, $entries, $dryRun, $publish, $local);
    }

    /** @param non-empty-list<Entry> $entries
     * @return list<ReportItem>
     */
    public function importEntries(User $actor, array $entries, bool $dryRun, bool $publish, bool $local): array
    {
        if ($local && (! $publish || ! QuestionRevision::allowsLocalContent())) {
            throw new ImportRejected('uso_local_indisponivel', 'publication');
        }

        for ($attempt = 0; ; $attempt++) {
            try {
                return DB::transaction(function () use ($actor, $entries, $dryRun, $publish, $local): array {
                    $currentActor = EditorialRevision::lockActor($actor);
                    Gate::forUser($currentActor)->authorize('import', QuestionRevision::class);
                    if ($publish) {
                        EditorialMedia::serializePublication();
                    }

                    return $this->process($currentActor, $entries, $dryRun, $publish, $local);
                }, 3);
            } catch (ImportRejected $error) {
                if ($error->codeName !== 'identidade_criada_em_paralelo' || $attempt === 2) {
                    throw $error;
                }

                usleep(random_int(5_000, 20_000));
            }
        }
    }

    /** @param non-empty-list<Entry> $entries
     * @return list<ReportItem>
     */
    private function process(User $actor, array $entries, bool $dryRun, bool $publish, bool $local): array
    {
        $documents = array_column($entries, 'document');
        $uuids = array_unique(array_map(fn ($document): string => $document->id, $documents));
        $objectiveKeys = array_unique(array_map(fn ($document): string => $document->objective_key, $documents));
        $objectives = LearningObjective::query()->with('topic.parent.parent')->whereIn('key', $objectiveKeys)->get()->keyBy('key');

        $questions = Question::query()->whereIn('public_id', $uuids)->orderBy('id')->lockForUpdate()->get()->keyBy('public_id');
        $existing = QuestionRevision::query()->whereIn('question_id', $questions->modelKeys())
            ->orderBy('id')->lockForUpdate()->get();
        $existing->load('options');
        $existingById = $existing->keyBy('id');
        $questionMap = $questions->keyBy('id');
        $revisions = [];
        $latest = [];
        foreach ($existing as $revision) {
            $revision->setRelation('question', $questionMap->get($revision->question_id));
            $revisions[$revision->question_id][$revision->revision_no] = $revision;
            $latest[$revision->question_id] = max($latest[$revision->question_id] ?? 0, $revision->revision_no);
        }

        $records = DB::table('import_records')->whereIn('revision_id', $existing->modelKeys())->get()->keyBy('revision_id');
        $optionIds = array_merge(...array_map(fn ($document): array => array_map(fn ($option): string => $option->id, $document->options), $documents));
        $usedOptions = Option::query()->whereIn('public_id', $optionIds)->pluck('revision_id', 'public_id');
        $fingerprints = [];
        foreach ($documents as $document) {
            $texts = array_map(fn ($option): string => QuestionBatch::normalized($option->text_md), $document->options);
            sort($texts, SORT_STRING);
            $fingerprints[$document->id.':'.$document->revision] = hash('sha256', CanonicalQuestionJson::encode([QuestionBatch::normalized($document->stem_md), $texts]));
        }
        $matches = DB::table('import_records')->join('question_revisions', 'question_revisions.id', '=', 'import_records.revision_id')
            ->whereIn('fingerprint', array_unique($fingerprints))
            ->selectRaw('fingerprint, min(question_id) as first_question, max(question_id) as last_question')
            ->groupBy('fingerprint')->get()->keyBy('fingerprint');

        $batchQuestions = [];
        foreach ($documents as $document) {
            $batchQuestions[$fingerprints[$document->id.':'.$document->revision]][$document->id] = true;
        }

        $plan = [];
        $report = [];
        $next = [];
        $toPublish = [];
        $plannedCurrent = [];
        foreach ($entries as $entry) {
            $document = $entry['document'];
            $question = $questions->get($document->id);
            $snapshot = $this->snapshot($entry, $objectives->get($document->objective_key));
            $revision = $question === null ? null : ($revisions[$question->id][$document->revision] ?? null);
            $fingerprint = $fingerprints[$document->id.':'.$document->revision];
            $match = $matches->get($fingerprint);
            $duplicate = count($batchQuestions[$fingerprint]) > 1 || ($match !== null
                && ($question === null || (int) $match->first_question !== $question->id || (int) $match->last_question !== $question->id));

            if ($question?->visibility === 'withdrawn') {
                throw new ImportRejected('questao_retirada', $entry['path'], $document->id);
            }
            $activate = $publish && $revision?->status !== 'published';
            if ($activate && $document->rights->license === 'pending'
                && (! $local || $document->source->kind !== 'official_exam')) {
                throw new ImportRejected('direitos_pendentes', $entry['path'].'.rights.license', $document->id);
            }

            if ($revision !== null) {
                $record = $records->get($revision->id);
                if ($record === null || $record->hash_algorithm !== CanonicalQuestionJson::ALGORITHM
                    || $record->imported_hash !== $entry['hash'] || (int) $record->draft_version !== $revision->draft_version
                    || $record->editorial_hash !== $revision->content_hash || $record->editorial_hash !== EditorialRevision::hash($revision)) {
                    throw new ImportRejected('conflito_de_revisao', $entry['path'], $document->id);
                }
                $candidate = $revision;
            } else {
                $expected = $next[$document->id] ?? ($question === null ? 1 : ($latest[$question->id] ?? 0) + 1);
                if ($document->revision !== $expected) {
                    throw new ImportRejected('sequencia_de_revisao_invalida', $entry['path'].'.revision', $document->id);
                }
                $next[$document->id] = $expected + 1;

                foreach ($document->options as $index => $option) {
                    if ($usedOptions->has($option->id)) {
                        throw new ImportRejected('uuid_de_opcao_existente', $entry['path'].".options.{$index}.id", $document->id);
                    }
                }

                try {
                    $bindings = $this->media->bindings(
                        $actor->editorial_identity ?? throw new LogicException('Identidade editorial ausente.'),
                        [$document->stem_md, ...array_map(fn ($option) => $option->text_md, $document->options)],
                        [$document->explanation_md, ...array_map(fn ($option) => $option->explanation_md, $document->options)],
                    );
                } catch (ValidationException) {
                    throw new ImportRejected('midia_nao_autorizada', $entry['path'].'.media_ids', $document->id);
                }
                $used = EditorialMedia::ids($bindings);
                $declared = array_map('strtolower', $document->media_ids);
                sort($used, SORT_STRING);
                sort($declared, SORT_STRING);
                if ($used !== $declared) {
                    throw new ImportRejected('midia_nao_autorizada', $entry['path'].'.media_ids', $document->id);
                }
                $candidate = $this->draft($actor, $question ?? (new Question)->forceFill(['public_id' => $document->id, 'visibility' => 'active']),
                    $entry, $snapshot, $used === [] ? [] : $bindings);
                $plan[] = ['entry' => $entry, 'revision' => $candidate, 'fingerprint' => $fingerprint];
            }

            if ($activate) {
                $current = $question?->current_revision_id;
                $previous = $plannedCurrent[$document->id] ?? ($current === null ? null : $existingById->get($current));
                try {
                    $this->publisher->validateImportPublication($actor, $candidate, $previous, $local);
                } catch (ValidationException $error) {
                    $field = array_key_first($error->errors());
                    $suffix = match ($field) {
                        'revision', 'change_kind' => $field,
                        'media' => 'media_ids',
                        default => 'publication',
                    };
                    throw new ImportRejected('publicacao_recusada', $entry['path'].'.'.$suffix, $document->id);
                } catch (AuthorizationException|HttpException) {
                    throw new ImportRejected('publicacao_recusada', $entry['path'].'.publication', $document->id);
                }
                $plannedCurrent[$document->id] = $candidate;
                if ($revision !== null) {
                    $toPublish[] = $candidate;
                }
            }

            $report[] = [
                'id' => $document->id, 'revision' => $document->revision, 'sha256' => $entry['hash'],
                'result' => match (true) {
                    $activate => $dryRun ? 'publicaria' : 'publicada',
                    $revision !== null => 'sem_mudanca',
                    default => $dryRun ? 'criaria_rascunho' : 'rascunho_criado',
                },
                'duplicate_content' => $duplicate,
            ];
        }

        if ($dryRun || ($plan === [] && $toPublish === [])) {
            return $report;
        }

        $newIds = array_diff(array_keys($next), $questions->keys()->all());
        if ($newIds !== []) {
            $time = now();
            $rows = array_map(fn (string $uuid): array => ['public_id' => $uuid, 'created_at' => $time, 'updated_at' => $time], $newIds);
            if (DB::table('questions')->insertOrIgnore($rows) !== count($rows)) {
                throw new ImportRejected('identidade_criada_em_paralelo');
            }
            $questions = $questions->merge(Question::query()->whereIn('public_id', $newIds)->get())->keyBy('public_id');
        }

        foreach ($plan as $item) {
            $question = $questions->get($item['entry']['document']->id)
                ?? throw new LogicException('Questão do plano de importação ausente.');
            $revision = $item['revision'];
            $this->persist($actor, $question, $revision, $item['entry'], $item['fingerprint']);
            if ($publish) {
                $toPublish[] = $revision;
            }
        }

        usort($toPublish, fn (QuestionRevision $left, QuestionRevision $right): int => [$left->question_id, $left->revision_no] <=> [$right->question_id, $right->revision_no]);
        $this->publisher->publishImport($actor, $toPublish, $local);

        return $report;
    }

    /** @param Entry $entry
     * @return array{objective_id: int, taxonomy: array<string, array{key: string, label: string}>}
     */
    private function snapshot(array $entry, ?LearningObjective $objective): array
    {
        $document = $entry['document'];
        if ($objective === null) {
            throw new ImportRejected('objetivo_inexistente', $entry['path'].'.objective_key', $document->id);
        }

        $taxonomy = $objective->snapshot();
        foreach (['area', 'discipline', 'topic'] as $kind) {
            if ($taxonomy[$kind]['key'] !== $document->taxonomy->{$kind}) {
                throw new ImportRejected('cadeia_taxonomica_invalida', $entry['path'].'.taxonomy.'.$kind, $document->id);
            }
        }

        return ['objective_id' => $objective->id, 'taxonomy' => $taxonomy];
    }

    /** @param Entry $entry
     * @param  array{objective_id: int, taxonomy: array<string, array{key: string, label: string}>}  $snapshot
     * @param  array{}|array{prompt: list<string>, feedback: list<string>}  $bindings
     */
    private function draft(User $actor, Question $question, array $entry, array $snapshot, array $bindings): QuestionRevision
    {
        $document = $entry['document'];
        $revision = new QuestionRevision;
        $revision->forceFill([
            'revision_no' => $document->revision,
            'author_id' => $actor->id,
            'author_identity' => $actor->editorial_identity,
            'learning_objective_id' => $snapshot['objective_id'],
            'taxonomy_snapshot' => $snapshot['taxonomy'],
            'type' => $document->type,
            'locale' => $document->locale,
            'stem_md' => $document->stem_md,
            'explanation_md' => $document->explanation_md,
            'difficulty' => $document->difficulty,
            'origin' => $document->source->kind,
            'reference_title' => $document->references[0]->title,
            'reference_locator' => $document->references[0]->locator,
            'license_code' => $document->rights->license,
            'rights_evidence' => $document->rights->evidence,
            'attribution' => $document->rights->attribution,
            'change_kind' => $document->change_kind,
            'status' => 'draft',
            'validity' => 'valid',
            'access' => 'readable',
            'draft_version' => 1,
            'media_bindings' => $bindings,
            'import_metadata' => (object) ([
                'objective' => $document->objective, 'source' => $document->source,
                'references' => $document->references, 'provenance' => $document->provenance,
            ] + (isset($document->feedback_kind) ? ['feedback_kind' => $document->feedback_kind] : [])),
        ]);
        $revision->setRelation('question', $question);

        $options = [];
        foreach ($document->options as $index => $option) {
            $options[] = (new Option)->forceFill([
                'public_id' => $option->id, 'position' => $index + 1,
                'text_md' => $option->text_md, 'explanation_md' => $option->explanation_md,
                'is_correct' => $option->is_correct, 'truth_value' => $option->truth_value ?? null,
            ]);
        }
        $revision->setRelation('options', new Collection($options));

        return $revision->forceFill(['content_hash' => EditorialRevision::hash($revision)]);
    }

    /** @param Entry $entry */
    private function persist(User $actor, Question $question, QuestionRevision $revision, array $entry, string $fingerprint): void
    {
        $revision->forceFill(['question_id' => $question->id])->save();
        DB::table('options')->insert($revision->options->map(fn (Option $option): array => [
            'revision_id' => $revision->id,
        ] + $option->getAttributes())->all());
        DB::table('import_records')->insert([
            'revision_id' => $revision->id, 'actor_id' => $actor->id, 'hash_algorithm' => CanonicalQuestionJson::ALGORITHM,
            'imported_hash' => $entry['hash'], 'editorial_hash' => $revision->content_hash, 'draft_version' => 1,
            'fingerprint' => $fingerprint, 'created_at' => now(),
        ]);
        EditorialRevision::event($revision, $actor, 'draft_imported');
    }
}
