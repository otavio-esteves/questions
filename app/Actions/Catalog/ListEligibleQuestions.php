<?php

namespace App\Actions\Catalog;

use App\Models\QuestionRevision;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** @phpstan-type Summary array{id: string, revision: int, prompt: string, discipline: string, topic: string, type: string, difficulty: string, origin: string, exam: ?string} */
final class ListEligibleQuestions
{
    public const EXAM_EXPRESSION = "import_metadata->'source'->>'exam'";

    public const CNH_BANK = 'Banco Nacional de Questões da CNH';

    /** @param array<string, mixed> $input
     * @return array{questions: LengthAwarePaginator<int, Summary>, filters: array<string, string|int>}
     */
    public function handle(array $input): array
    {
        [$query, $filters] = $this->filtered($input);
        $questions = $query->with('question:id,public_id')->orderByDesc('id')->paginate(20, [
            'id', 'question_id', 'revision_no', 'stem_md', 'taxonomy_snapshot', 'type', 'difficulty', 'origin', 'import_metadata',
        ])->appends($filters)->through(self::summary(...));

        return ['questions' => $questions, 'filters' => $filters];
    }

    /** @param array<string, mixed> $filters
     * @return Builder<QuestionRevision>
     */
    public function editions(array $filters = []): Builder
    {
        [$query] = $this->filtered($filters);

        return $query->where('origin', 'official_exam')->whereNotNull('import_metadata->source->exam');
    }

    /** @return array<string, int> */
    public function examCounts(): array
    {
        $edition = self::EXAM_EXPRESSION;
        $counts = $this->editions()
            ->selectRaw($edition.' as edition, count(*) as total')->groupByRaw($edition)
            ->orderBy('edition')->limit(250)->toBase()->pluck('total', 'edition');

        /** @var array<string, int> $counts */
        $counts = $counts->map(static fn (mixed $count): int => (int) $count)->all();

        return $counts;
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
            'q' => ['nullable', 'string', 'max:200', 'not_regex:/\x00/'],
            'area' => $slug, 'discipline' => $slug, 'topic' => $slug,
            'type' => ['nullable', Rule::in(['single_choice', 'true_false'])],
            'difficulty' => ['nullable', Rule::in(['easy', 'medium', 'hard'])],
            'organization' => ['nullable', 'string', 'max:200'],
            'exam' => ['nullable', 'string', 'max:300', 'not_regex:/\x00/'],
            'exam_series' => ['nullable', Rule::in(['enem'])],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'role' => ['nullable', 'string', 'max:200'],
        ])->validate();
        $filters = array_filter($valid, static fn (string|int|null $value): bool => $value !== null);
        $query = QuestionRevision::query()->eligible();
        if (isset($filters['q'])) {
            $query->whereRaw('strpos(lower(stem_md), lower(?)) > 0', [$filters['q']]);
        }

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

        if (isset($filters['organization'])) {
            $query->whereRaw("lower(coalesce(import_metadata->'source'->>'organizer', import_metadata->'source'->>'organization')) = lower(?)", [$filters['organization']]);
        }
        if (isset($filters['role'])) {
            $query->whereRaw("lower(import_metadata->'source'->>'role') = lower(?)", [$filters['role']]);
        }
        if (isset($filters['exam'])) {
            $query->where('origin', 'official_exam')->whereRaw(self::EXAM_EXPRESSION.' = ?', [$filters['exam']]);
        }
        if (($filters['exam_series'] ?? null) === 'enem') {
            $query->where('origin', 'official_exam')->whereRaw(self::EXAM_EXPRESSION.' ~ ?', ['^ENEM [0-9]{4}$']);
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
            'exam' => $revision->origin === 'official_exam' ? ($revision->import_metadata?->source->exam ?? null) : null,
        ];
    }
}
