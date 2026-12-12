<?php

namespace App\Editorial;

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

        return hash('sha256', json_encode([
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
            'options' => $revision->options()->get()->map(fn (Option $option) => [
                $option->public_id,
                $option->position,
                $option->text_md,
                $option->is_correct,
                $option->explanation_md,
                $option->truth_value,
            ])->all(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public static function assertReviewable(QuestionRevision $revision): void
    {
        $options = $revision->options()->get();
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
    }

    public static function assertRights(QuestionRevision $revision): void
    {
        if ($revision->license_code === 'pending' || ! in_array($revision->license_code, self::LICENSES, true)
            || blank($revision->rights_evidence) || blank($revision->attribution)
        ) {
            throw ValidationException::withMessages(['editorial' => __('Informe a licença, a evidência dos direitos e a atribuição.')]);
        }
    }

    public static function event(QuestionRevision $revision, User $actor, string $kind): void
    {
        DB::table('revision_events')->insert([
            'revision_id' => $revision->id,
            'actor_id' => $actor->id,
            'kind' => $kind,
            'content_hash' => $revision->content_hash,
            'created_at' => now(),
        ]);
    }
}
