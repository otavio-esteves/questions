<?php

namespace App\Actions\Catalog;

use App\Editorial\EditorialMarkdown;
use App\Models\QuestionRevision;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

/** @phpstan-type Summary array{id: string, revision: int, prompt: string, discipline: string, topic: string, type: string, difficulty: string, origin: string, exam: ?string, number: ?string, attribution: string, feedback_kind: string, paper_number?: int} */
final class ListEligibleQuestions
{
    public const EXAM_EXPRESSION = "import_metadata->'source'->>'exam'";

    private const ORGANIZATION = "coalesce(import_metadata->'source'->>'organizer', import_metadata->'source'->>'organization')";

    private const YEAR = "import_metadata->'source'->>'year'";

    public const CNH_BANK = 'Banco Nacional de Questões da CNH';

    public const INSS_2022 = 'INSS 2022 · Técnico do Seguro Social';

    public const MOTORISTA = 'Motorista II · Caraguatatuba 2024';

    public const AGENTE_TRANSITO = 'Agente de Fiscalização de Trânsito · Caraguatatuba 2024';

    // Os dois cadernos da FGV usam as mesmas alternativas. A posição no tipo 2 aponta para o número no tipo 1.
    public const TYPE_TWO_ORDER = [
        self::MOTORISTA => [
            15, 4, 2, 12, 3, 1, 10, 14, 8, 11, 13, 9, 5, 7, 6, 17, 28, 16, 30, 23,
            20, 25, 19, 27, 18, 24, 29, 26, 22, 21, 38, 39, 32, 31, 36, 37, 40, 34, 35, 33,
        ],
        self::AGENTE_TRANSITO => [
            8, 1, 10, 5, 6, 7, 4, 3, 2, 9, 17, 15, 14, 18, 12, 11, 16, 13, 22, 24,
            26, 23, 20, 19, 21, 25, 30, 27, 28, 29, 50, 31, 47, 40, 42, 41, 34, 37, 38, 43,
            35, 39, 49, 36, 33, 45, 32, 46, 44, 48,
        ],
    ];

    public const ENEM_LANGUAGES = ['ingles' => 'Inglês', 'espanhol' => 'Espanhol'];

    private const ENEM_AREAS = [1 => ['linguagens', 'ciencias-humanas'], 2 => ['ciencias-da-natureza', 'matematica']];

    public static function typeTwoNumber(string $edition, int $original): ?int
    {
        $position = array_search($original, self::TYPE_TWO_ORDER[$edition] ?? [], true);

        return $position === false ? null : $position + 1;
    }

    public static function isEnem(mixed $edition): bool
    {
        return is_string($edition) && preg_match('/^ENEM [0-9]{4}$/D', $edition) === 1;
    }

    public static function paperFamily(string $edition): string
    {
        return match (true) {
            self::isEnem($edition) => 'enem',
            str_contains($edition, 'Exame de Ordem') => 'oab',
            $edition === self::CNH_BANK => 'cnh',
            default => 'concursos',
        };
    }

    /** @param array<string, mixed> $input
     * @return array{questions: LengthAwarePaginator<int, Summary>, filters: array<string, string|int>, feedbackKind: string}
     */
    public function handle(array $input): array
    {
        [$query, $filters] = $this->filtered($input);
        $summary = self::selectionSummary($query);
        if (isset($filters['exam']) && $filters['exam'] !== self::CNH_BANK) {
            $this->orderByPaper($query, $filters);
        }
        $questions = $query->with('question:id,public_id')->orderByDesc('id')->paginate(20, [
            'id', 'question_id', 'revision_no', 'stem_md', 'taxonomy_snapshot', 'type', 'difficulty', 'origin', 'import_metadata', 'attribution',
        ], total: $summary['count'])->appends($filters)->through(function (QuestionRevision $revision) use ($filters): array {
            $item = self::summary($revision);
            if (($filters['paper_type'] ?? null) === 2 && $item['number'] !== null) {
                $number = self::typeTwoNumber((string) $filters['exam'], (int) $item['number']);
                if ($number !== null) {
                    $item['paper_number'] = $number;
                }
            }

            return $item;
        });

        return ['questions' => $questions, 'filters' => $filters, 'feedbackKind' => $summary['feedbackKind']];
    }

    /** @param Builder<QuestionRevision> $query
     * @return array{count: int, feedbackKind: string}
     */
    public static function selectionSummary(Builder $query): array
    {
        $kind = "coalesce(import_metadata->>'feedback_kind', 'analysis')";
        $row = (clone $query)->toBase()->selectRaw("count(*) as total, min($kind) as first_kind, max($kind) as last_kind")->first();

        return [
            'count' => (int) $row->total,
            'feedbackKind' => $row->first_kind === $row->last_kind ? ($row->first_kind ?? 'analysis') : 'mixed',
        ];
    }

    /** @param Builder<QuestionRevision> $query
     * @param  array<string, int|string>  $filters
     */
    public function orderByPaper(Builder $query, array $filters): void
    {
        $number = "CASE WHEN import_metadata->'source'->>'number' ~ '^[0-9]{1,3}$'
            THEN (import_metadata->'source'->>'number')::integer END";
        if (($filters['paper_type'] ?? null) === 2) {
            $order = self::TYPE_TWO_ORDER[$filters['exam']] ?? throw new \LogicException('Caderno indisponível.');
            $query->orderByRaw("array_position(?::integer[], $number) ASC NULLS LAST", ['{'.implode(',', $order).'}']);
        }
        $query->orderByRaw("$number ASC NULLS LAST");
    }

    /**
     * @param  array<string, int|string>  $filters
     * @return list<array{filters: array<string, int|string>, label: string, active: bool, clears: bool}>
     */
    public function dayChoices(array $filters): array
    {
        if (! self::isEnem($filters['exam'] ?? null)) {
            return [];
        }
        $base = Arr::except($filters, ['exam_day', 'language', 'number']);
        $subjects = ['area', 'discipline', 'topic', 'role'];
        $selected = Arr::only($base, $subjects);
        $areas = [];
        if (isset($selected['area'])) {
            $areas = [$selected['area']];
        } elseif ($selected !== []) {
            [$query] = $this->filtered($selected + Arr::only($base, ['exam', 'year', 'organization']));
            $areas = $query->toBase()->selectRaw("taxonomy_snapshot->'area'->>'key' as area_key")
                ->distinct()->limit(4)->pluck('area_key')->all();
        }

        $choices = [];
        foreach (['ingles', 'espanhol', null] as $language) {
            $day = $language === null ? 2 : 1;
            $active = ($filters['exam_day'] ?? null) === $day && ($filters['language'] ?? null) === $language;
            $target = $base + ['exam_day' => $day];
            if ($language !== null) {
                $target['language'] = $language;
            }
            $remove = [];
            if ($areas !== [] && ! array_intersect($areas, self::ENEM_AREAS[$day])) {
                $remove = $subjects;
            } elseif (isset($selected['role']) && ($language === null || $selected['role'] !== self::ENEM_LANGUAGES[$language])) {
                $remove = ['role'];
            }
            if (in_array($selected['topic'] ?? null, ['ingles', 'espanhol'], true) && $selected['topic'] !== $language) {
                $remove[] = 'topic';
            }
            $choices[] = [
                'filters' => $active ? $filters : Arr::except($target, $remove),
                'label' => $language === null ? __('2º dia') : __('1º dia · :language', ['language' => __(self::ENEM_LANGUAGES[$language])]),
                'active' => $active,
                'clears' => ! $active && $remove !== [],
            ];
        }

        return $choices;
    }

    /** @param array<string, mixed> $filters
     * @return Builder<QuestionRevision>
     */
    public function editions(array $filters = []): Builder
    {
        [$query] = $this->filtered($filters);

        return $query->where('origin', 'official_exam')->whereNotNull('import_metadata->source->exam');
    }

    /** @param array<string, mixed> $input
     * @return LengthAwarePaginator<int|string, covariant array{filters: non-empty-array<string, int|string>, title: string, count: int}>
     */
    public function examCounts(array $input = []): LengthAwarePaginator
    {
        [$query, $filters] = $this->filtered($input);
        $edition = self::EXAM_EXPRESSION;
        $page = $this->groupEditions($query)->selectRaw("$edition as edition, count(*) as total")
            ->groupByRaw($edition)->orderByRaw('year desc nulls last')
            ->orderByRaw("case when $edition like 'ENEM %' or $edition like '%Exame de Ordem%' then $edition end desc nulls last")
            ->orderBy('edition')->orderBy('organization')
            ->paginate(20)->appends($filters);

        return $page->through(function (stdClass $row) use ($filters): array {
            $identity = ['exam' => (string) $row->edition];
            if ($row->year !== null) {
                $identity['year'] = (string) $row->year;
            }
            if ($row->organization !== null) {
                $identity['organization'] = (string) $row->organization;
            }

            $title = (string) $row->edition;
            if ($row->year !== null && ! str_contains($title, (string) $row->year)) {
                $title .= ' · '.$row->year;
            }
            if ($row->organization !== null) {
                $title .= ' · '.$row->organization;
            }

            return [
                'filters' => $identity + $filters,
                'title' => $title,
                'count' => (int) $row->total,
            ];
        });
    }

    /** @param Builder<QuestionRevision> $query */
    private function groupEditions(Builder $query): \Illuminate\Database\Query\Builder
    {
        $organization = self::ORGANIZATION;
        $year = self::YEAR;

        return (clone $query)->where('origin', 'official_exam')->whereNotNull('import_metadata->source->exam')
            ->toBase()->select([])->selectRaw("min($organization) as organization, $year as year")
            ->groupByRaw("lower($organization), $year");
    }

    /** @param Builder<QuestionRevision> $query */
    public function ambiguousEdition(Builder $query): bool
    {
        return $this->groupEditions($query)->offset(1)->limit(1)->exists();
    }

    /** @param Builder<QuestionRevision> $query
     * @param  array<string, int|string>  $filters
     * @return array<string, int|string>
     */
    public function pinEdition(Builder $query, array $filters): array
    {
        if (! isset($filters['exam'])) {
            return $filters;
        }
        $editions = $this->groupEditions($query)->limit(2)->get();
        if ($editions->count() > 1) {
            throw ValidationException::withMessages(['exam' => __('Escolha a edição pela banca e pelo ano antes de começar.')]);
        }
        $edition = $editions->first();
        if ($edition !== null) {
            // Fixar a identidade também quando o link antigo só trazia o nome.
            $query->whereRaw('lower('.self::ORGANIZATION.') IS NOT DISTINCT FROM lower(?)', [$edition->organization])
                ->whereRaw(self::YEAR.' IS NOT DISTINCT FROM ?', [$edition->year]);
            $filters += array_filter(['organization' => $edition->organization, 'year' => $edition->year], fn ($value) => $value !== null);
        }

        return $filters;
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
            'organization' => ['nullable', 'string', 'max:200', 'not_regex:/\x00/'],
            'exam' => ['nullable', 'string', 'max:300', 'not_regex:/\x00/'],
            'exam_series' => ['nullable', Rule::in(['enem'])],
            'exam_day' => ['nullable', 'integer', Rule::in([1, 2])],
            'language' => ['nullable', 'string', Rule::in(array_keys(self::ENEM_LANGUAGES))],
            'paper_type' => ['nullable', 'integer', Rule::in([1, 2])],
            'number' => ['nullable', 'integer', 'between:1,999'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'role' => ['nullable', 'string', 'max:200'],
        ])->validate();
        $filters = array_filter($valid, static fn (string|int|null $value): bool => $value !== null);
        if (isset($filters['paper_type'])) {
            if (! isset(self::TYPE_TWO_ORDER[$filters['exam'] ?? ''])) {
                throw ValidationException::withMessages(['paper_type' => __('Escolha um caderno disponível para esta prova.')]);
            }
            $filters['paper_type'] = (int) $filters['paper_type'];
        }
        if (isset($filters['exam_day']) || isset($filters['language'])) {
            if (! self::isEnem($filters['exam'] ?? null) || ! isset($filters['exam_day'])
                || (int) $filters['exam_day'] === 2 && isset($filters['language'])) {
                throw ValidationException::withMessages(['exam_day' => __('Escolha um dia e uma língua compatíveis com a edição do ENEM.')]);
            }
            $firstDay = (int) $filters['exam_day'] === 1;
            $filters['exam_day'] = $firstDay ? 1 : 2;
            if ($firstDay) {
                $filters['language'] ??= 'ingles';
            }
        }
        $query = QuestionRevision::query()->eligible();
        if (isset($filters['q'])) {
            $query->whereIn('question_revisions.id', DB::table('revision_prompts')->select('revision_id')
                ->whereRaw('strpos(lower(prompt), lower(?)) > 0', [$filters['q']]));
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
            $query->whereRaw('lower('.self::ORGANIZATION.') = lower(?)', [$filters['organization']]);
        }
        if (isset($filters['role'])) {
            $query->whereRaw("lower(import_metadata->'source'->>'role') = lower(?)", [$filters['role']]);
        }
        if (isset($filters['exam'])) {
            $query->where('origin', 'official_exam')->whereRaw(self::EXAM_EXPRESSION.' = ?', [$filters['exam']]);
        }
        if (isset($filters['number'])) {
            if (! isset($filters['exam']) || $filters['exam'] === self::CNH_BANK) {
                throw ValidationException::withMessages(['number' => __('Escolha uma prova numerada para localizar a questão.')]);
            }
            $number = (int) $filters['number'];
            $filters['number'] = $number;
            if (($filters['paper_type'] ?? null) === 2) {
                $number = self::TYPE_TWO_ORDER[$filters['exam']][$number - 1] ?? 0;
            }
            $query->whereRaw("import_metadata->'source'->>'number' = ?", [(string) $number]);
        }
        if (isset($filters['exam_day'])) {
            $query->whereIn('taxonomy_snapshot->area->key', self::ENEM_AREAS[$filters['exam_day']]);
            if ($filters['exam_day'] === 1) {
                $language = self::ENEM_LANGUAGES[$filters['language']] ?? throw new \LogicException('Língua inválida.');
                $query->where(fn (Builder $scope) => $scope->whereNull('import_metadata->source->role')
                    ->orWhere('import_metadata->source->role', $language));
            }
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
        $prompt = app(EditorialMarkdown::class)->promptText($revision->stem_md);
        $source = $revision->origin === 'official_exam' ? $revision->import_metadata?->source : null;
        if ($source !== null) {
            $prompt = preg_replace('/^Questão \d+(?: do ENEM \d{4})?\. (?:Enunciado(?: e alternativas)?\. )?/u', '', $prompt) ?? $prompt;
        }

        return [
            'id' => $revision->question->public_id,
            'revision' => $revision->revision_no,
            'prompt' => Str::limit($prompt, 280),
            'discipline' => $revision->taxonomy_snapshot['discipline']['label'],
            'topic' => $revision->taxonomy_snapshot['topic']['label'],
            'type' => $revision->type,
            'difficulty' => $revision->difficulty,
            'origin' => $revision->origin,
            'attribution' => $revision->attribution ?? '',
            'feedback_kind' => $revision->feedbackKind(),
            'exam' => $source->exam ?? null,
            'number' => is_string($source->number ?? null) && ctype_digit($source->number) ? $source->number : null,
        ];
    }
}
