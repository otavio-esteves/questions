<?php

namespace App\Actions\Catalog;

use App\Models\QuestionRevision;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** @phpstan-type Summary array{id: string, revision: int, prompt: string, discipline: string, topic: string, type: string, difficulty: string, origin: string} */
final class ListEligibleQuestions
{
    /** @param array<string, mixed> $input
     * @return array{questions: LengthAwarePaginator<int, Summary>, filters: array<string, string|int>}
     */
    public function handle(array $input): array
    {
        [$query, $filters] = $this->filtered($input);
        $questions = $query->with('question:id,public_id')->orderByDesc('id')->paginate(20, [
            'id', 'question_id', 'revision_no', 'stem_md', 'taxonomy_snapshot', 'type', 'difficulty', 'origin',
        ])->appends($filters)->through(self::summary(...));

        return ['questions' => $questions, 'filters' => $filters];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{Builder<QuestionRevision>, array<string, string|int>}
     */
    public function filtered(array $input): array
    {
        $slug = ['nullable', 'string', 'max:100', 'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D'];
        /** @var array<string, string|int|null> $valid */
        $valid = Validator::make($input, [
            'area' => $slug, 'discipline' => $slug, 'topic' => $slug,
            'type' => ['nullable', Rule::in(['single_choice', 'true_false'])],
            'difficulty' => ['nullable', Rule::in(['easy', 'medium', 'hard'])],
            'organization' => ['nullable', 'string', 'max:200'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'role' => ['nullable', 'string', 'max:200'],
        ])->validate();
        $filters = array_filter($valid, static fn (string|int|null $value): bool => $value !== null);
        $query = QuestionRevision::query()->eligible();

        foreach (['area', 'discipline', 'topic'] as $name) {
            if (isset($filters[$name])) {
                $query->where("taxonomy_snapshot->{$name}->key", $filters[$name]);
            }
        }

        foreach (['type', 'difficulty'] as $name) {
            if (isset($filters[$name])) {
                $query->where($name, $filters[$name]);
            }
        }

        foreach (['organization', 'role'] as $name) {
            if (isset($filters[$name])) {
                $query->whereRaw("lower(import_metadata->'source'->>?::text) = lower(?)", [$name, $filters[$name]]);
            }
        }

        if (isset($filters['year'])) {
            $query->where('import_metadata->source->year', (string) $filters['year']);
        }

        return [$query, $filters];
    }

    /** @return Summary */
    public static function summary(QuestionRevision $revision): array
    {
        return [
            'id' => $revision->question->public_id,
            'revision' => $revision->revision_no,
            'prompt' => Str::limit(Str::squish(strip_tags($revision->stem_md)), 280),
            'discipline' => $revision->taxonomy_snapshot['discipline']['label'],
            'topic' => $revision->taxonomy_snapshot['topic']['label'],
            'type' => $revision->type,
            'difficulty' => $revision->difficulty,
            'origin' => $revision->origin,
        ];
    }
}
