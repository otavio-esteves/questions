<?php

namespace App\Editorial;

use App\Editorial\Import\CanonicalQuestionJson;
use App\Editorial\Import\QuestionBatch;
use App\Models\Option;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditorialRevision
{
    public const LICENSES = ['pending', 'CC-BY-4.0', 'CC-BY-SA-4.0', 'CC0-1.0', 'public-domain', 'permission-specific'];

    public static function lockActor(User $actor): User
    {
        return User::query()->whereKey($actor->getKey())->lockForUpdate()->firstOrFail();
    }

    public static function lock(QuestionRevision $candidate): QuestionRevision
    {
        $question = Question::query()->whereKey($candidate->question_id)->lockForUpdate()->firstOrFail();
        $revision = $question->revisions()->whereKey($candidate->getKey())->lockForUpdate()->firstOrFail();
        $revision->setRelation('question', $question);

        return $revision;
    }

    public static function hash(QuestionRevision $revision): string
    {
        $snapshot = $revision->taxonomy_snapshot;
        $taxonomy = [];

        // PostgreSQL jsonb reorders object keys. Use a fixed projection for the hash.
        foreach (['area', 'discipline', 'topic', 'objective'] as $level) {
            $taxonomy[$level] = [$snapshot[$level]['key'], $snapshot[$level]['label']];
        }

        $revision->loadMissing('options');
        $projection = [
            'question' => $revision->question?->public_id,
            'revision' => $revision->revision_no,
            'type' => $revision->type ?? 'single_choice',
            'locale' => $revision->locale ?? 'pt-BR',
            'origin' => $revision->origin ?? 'original',
            'change_kind' => $revision->change_kind ?? 'initial',
            'taxonomy' => $taxonomy,
            'stem' => $revision->stem_md,
            'explanation' => $revision->explanation_md,
            'difficulty' => $revision->difficulty,
            'reference' => [$revision->reference_title, $revision->reference_locator],
            'rights' => [$revision->license_code, $revision->rights_evidence, $revision->attribution],
            'options' => $revision->options->map(fn (Option $option) => [
                $option->public_id,
                $option->position,
                $option->text_md,
                $option->is_correct,
                $option->explanation_md,
                $option->truth_value,
            ])->all(),
        ];

        if ($revision->import_metadata !== null) {
            $projection['import_metadata'] = CanonicalQuestionJson::encode($revision->import_metadata);
        }
        if (! empty($revision->media_bindings)) {
            $projection['media'] = [$revision->media_bindings['prompt'], $revision->media_bindings['feedback']];
        }

        return hash('sha256', json_encode($projection, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** @param array<int, string> $texts */
    public static function assertDistinctOptions(array $texts): void
    {
        $seen = [];
        foreach ($texts as $index => $text) {
            $normalized = QuestionBatch::normalized($text);
            if (isset($seen[$normalized])) {
                throw ValidationException::withMessages(["options.$index.text" => __('Esta alternativa repete outra. Escreva um texto diferente.')]);
            }
            $seen[$normalized] = true;
        }
    }

    public static function assertReviewable(QuestionRevision $revision): void
    {
        $revision->loadMissing('options');
        $options = $revision->options;
        $validOptions = $options->count() >= 2
            && $options->count() <= 6
            && $options->where('is_correct', true)->count() === 1
            && $options->every(fn (Option $option) => filled($option->text_md) && filled($option->explanation_md));

        if ($revision->type === 'true_false') {
            $validOptions = $validOptions && $options->count() === 2
                && $options->pluck('truth_value')->sort()->values()->all() === [false, true];
        } else {
            $validOptions = $validOptions && $options->every(fn (Option $option) => $option->truth_value === null);
        }

        if (! $validOptions || blank($revision->stem_md) || blank($revision->explanation_md)
            || blank($revision->reference_title) || blank($revision->reference_locator)
        ) {
            throw ValidationException::withMessages(['editorial' => __('Complete o enunciado, as alternativas, as explicações e a referência.')]);
        }

        self::assertDistinctOptions($options->pluck('text_md')->all());
    }

    public static function assertRights(QuestionRevision $revision): void
    {
        if ($revision->license_code === 'pending' || ! in_array($revision->license_code, self::LICENSES, true)
            || blank($revision->rights_evidence) || blank($revision->attribution)
        ) {
            throw ValidationException::withMessages(['editorial' => __('Informe a licença, a evidência dos direitos e a atribuição.')]);
        }

        self::assertMediaAvailable($revision);
        if ($revision->media_bindings !== [] && DB::table('media_assets')
            ->whereIn('public_id', EditorialMedia::ids($revision->media_bindings))->where('license_code', 'pending')->exists()) {
            throw ValidationException::withMessages(['media' => __('As imagens precisam de direitos verificados para publicação.')]);
        }
    }

    public static function assertMediaAvailable(QuestionRevision $revision): void
    {
        if (! empty($revision->media_bindings)) {
            $ids = EditorialMedia::ids($revision->media_bindings);
            if (! EditorialMedia::lockAvailable($ids)) {
                throw ValidationException::withMessages(['media' => __('Remova as referências a imagens retiradas antes de publicar.')]);
            }
        }
    }

    public static function assertRevisionChange(QuestionRevision $revision, ?QuestionRevision $previous): void
    {
        if ($previous === null) {
            if ($revision->revision_no !== 1 || $revision->change_kind !== 'initial') {
                throw ValidationException::withMessages(['revision' => __('Publique a primeira revisão antes de substituí-la.')]);
            }

            return;
        }

        if ($revision->revision_no <= $previous->revision_no || $revision->change_kind === 'initial') {
            throw ValidationException::withMessages(['revision' => __('Somente uma revisão posterior à atual pode substituí-la.')]);
        }

        if ($revision->change_kind === 'editorial' && self::assessment($revision) !== self::assessment($previous)) {
            throw ValidationException::withMessages(['change_kind' => __('Alterações de enunciado, alternativas ou objetivo exigem mudança substantiva.')]);
        }
    }

    /** @return array<string, mixed> */
    private static function assessment(QuestionRevision $revision): array
    {
        $revision->loadMissing('options');

        return [
            'type' => $revision->type,
            'locale' => $revision->locale,
            'taxonomy' => array_map(fn (string $level): string => $revision->taxonomy_snapshot[$level]['key'], ['area', 'discipline', 'topic', 'objective']),
            'stem' => $revision->stem_md,
            'options' => $revision->options->map(static fn (Option $option): array => [
                $option->text_md, $option->is_correct, $option->truth_value,
            ])->all(),
        ];
    }

    public static function event(QuestionRevision $revision, User $actor, string $kind, ?string $reason = null): void
    {
        DB::table('revision_events')->insert([
            'revision_id' => $revision->id,
            'actor_id' => $actor->id,
            'kind' => $kind,
            'reason' => $reason,
            'content_hash' => $revision->content_hash,
            'created_at' => now(),
        ]);
    }
}
