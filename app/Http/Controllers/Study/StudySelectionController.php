<?php

namespace App\Http\Controllers\Study;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Review\ReviewAgenda;
use App\Http\StudyActorFromRequest;
use App\Models\User;
use App\Study\StudyPaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * @phpstan-import-type Goal from StudyPaths
 * @phpstan-import-type Activity from StudyPaths
 */
final class StudySelectionController
{
    public function __construct(private readonly ListEligibleQuestions $catalog) {}

    public function index(ReviewAgenda $agenda, Request $request, ?string $objetivo = null, ?string $profissao = null): View
    {
        $goals = StudyPaths::goals();
        $counts = $this->pathCounts($goals);
        if ($objetivo === null) {
            $actor = StudyActorFromRequest::existingActor($request);
            $user = $request->user();

            return view('study.selection', [
                'title' => __('O que você quer estudar?'), 'back' => route('home').'#start-study', 'catalogLink' => true,
                'sessions' => $actor?->activeSessions() ?? [],
                'hasDue' => $user instanceof User && $user->hasVerifiedEmail() && $agenda->dueQuestions($user->id) !== [],
                'choices' => collect($goals)->map(function (array $goal, string $key) use ($counts): array {
                    $activities = $goal['activities'] ?? array_merge(...array_column($goal['professions'] ?? [], 'activities'));
                    $count = $this->countActivities($activities, $counts);

                    return $this->choice($key, $goal['title'], $count, isset($goal['professions']) && $this->hasSources($activities),
                        route('study.selection', ['objetivo' => $key]), __($goal['description']));
                })->values(),
            ]);
        }

        $goal = $goals[$objetivo] ?? abort(404);
        $context = ['objetivo' => $objetivo];
        $title = __('Escolha o assunto');
        $subtitle = __($goal['title']);
        $back = route('study.selection').'#choice-'.$objetivo;
        $activities = $goal['activities'] ?? [];

        if ($profissao !== null) {
            $profession = $goal['professions'][$profissao] ?? abort(404);
            $title = __('Escolha o tema');
            $subtitle = __($goal['title']).' · '.__($profession['title']);
            $back = route('study.selection', $context).'#choice-'.$profissao;
            $context['profissao'] = $profissao;
            $activities = $profession['activities'];
        } elseif (isset($goal['professions'])) {
            return view('study.selection', [
                'title' => __('Escolha a profissão'), 'subtitle' => $subtitle, 'back' => $back,
                'choices' => collect($goal['professions'])->map(fn (array $profession, string $key): array => $this->choice(
                    $key, $profession['title'], $this->countActivities($profession['activities'], $counts), $this->hasSources($profession['activities']),
                    route('study.selection', $context + ['profissao' => $key]),
                ))->values(),
            ]);
        }

        return view('study.selection', [
            'title' => $objetivo === 'enem' ? __('ENEM') : $title,
            'subtitle' => $objetivo === 'enem' ? null : $subtitle, 'back' => $back,
            'byEdition' => $objetivo === 'enem',
            'choices' => collect($activities)->map(function (array $activity, string $key) use ($counts, $context): array {
                $count = $this->countActivities([$activity], $counts);

                $choice = $this->choice(
                    $key, $activity['title'], $count, isset($context['profissao']) && StudyPaths::sources($key) !== [],
                    route('study.activity', $context + ['atividade' => $key]),
                );

                return $choice + ['edition' => isset($activity['filter']['exam'])];
            })->values(),
        ]);
    }

    public function activity(Request $request, string $objetivo, string $atividade): View|RedirectResponse
    {
        $selected = StudyPaths::activity(['objetivo' => $objetivo, 'atividade' => $atividade] + $request->query());
        abort_unless($selected !== null && (! $request->query->has('profissao') || isset($selected['context']['profissao'])), 404);
        $context = $selected['context'];
        $choice = $selected['activity'];
        $selection = isset($choice['filter']['exam']) ? Arr::only($request->query(), ['exam_day', 'language', 'paper_type']) : [];

        return $this->activityView($choice['filter'] + $selection, $context, __($choice['title']), __($selected['group']));
    }

    public function edition(Request $request): View|RedirectResponse
    {
        $selection = Arr::only($request->query(), ['exam', 'year', 'organization', 'paper_type', 'exam_day', 'language']);
        abort_unless(is_string($selection['exam'] ?? null) && $selection['exam'] !== '', 404);

        return $this->activityView($selection, [], $selection['exam'], null);
    }

    /** @param array<string, mixed> $selection
     * @param  array<string, string>  $context
     */
    private function activityView(array $selection, array $context, string $title, ?string $subtitle): View|RedirectResponse
    {
        [$questions, $filters] = $this->catalog->filtered($selection);
        if (isset($filters['exam']) && $this->catalog->ambiguousEdition($questions)) {
            return to_route('paper.index', $filters);
        }

        $edition = $filters['exam'] ?? null;
        $back = $context !== [] ? StudyPaths::back($context) : route('paper.index').'#family-'.ListEligibleQuestions::paperFamily((string) $edition);
        if ($context === []) {
            $filters['edition_identity'] = 1;
        }

        return view('study.activity', [
            'title' => $title, 'subtitle' => $subtitle, 'back' => $back,
            'selectionRoute' => $context === [] ? 'paper.edition' : 'study.activity',
            'days' => $this->catalog->dayChoices($filters),
            'context' => $context, 'filters' => $filters, ...ListEligibleQuestions::selectionSummary($questions),
            'isInterview' => isset($context['profissao']), 'sources' => StudyPaths::sources($context['atividade'] ?? ''),
        ]);
    }

    /**
     * @param  array<string, Goal>  $goals
     * @return array<string, array<string, int>>
     */
    private function pathCounts(array $goals): array
    {
        $keys = ['area' => [], 'topic' => [], 'exam' => [], 'enem_area' => []];
        foreach ($goals as $goal) {
            $activities = $goal['activities'] ?? array_merge(...array_column($goal['professions'] ?? [], 'activities'));
            foreach ($activities as $activity) {
                [$kind, $key] = $this->countGroup($activity);
                if ($kind !== null) {
                    $keys[$kind][] = $key;
                }
            }
        }

        return [
            'area' => $this->countsFor('area', $keys['area']),
            'topic' => $this->countsFor('topic', $keys['topic']),
            'exam' => $this->countsFor('exam', $keys['exam']),
            'enem_area' => $this->countsFor('area', $keys['enem_area'], ['exam_series' => 'enem']),
        ];
    }

    /**
     * @param  'area'|'topic'|'exam'  $kind
     * @param  list<string>  $keys
     * @param  array{exam_series?: 'enem'}  $filters
     * @return array<string, int>
     */
    private function countsFor(string $kind, array $keys, array $filters = []): array
    {
        if ($keys === []) {
            return [];
        }

        $expression = $kind === 'exam'
            ? ListEligibleQuestions::EXAM_EXPRESSION
            : "taxonomy_snapshot->'{$kind}'->>'key'";
        $query = $kind === 'exam' ? $this->catalog->editions() : $this->catalog->filtered($filters)[0];

        return $query->whereIn(DB::raw($expression), array_unique($keys))
            ->selectRaw($expression.' as slug, count(*) as total')->groupBy('slug')->toBase()
            ->pluck('total', 'slug')->map(fn ($total): int => (int) $total)->all();
    }

    /**
     * @param  array<Activity>  $activities
     * @param  array<string, array<string, int>>  $counts
     */
    private function countActivities(array $activities, array $counts): int
    {
        return array_sum(array_map(function (array $activity) use ($counts): int {
            [$kind, $key] = $this->countGroup($activity);

            return $kind === null ? 0 : ($counts[$kind][$key] ?? 0);
        }, $activities));
    }

    /** @param Activity $activity
     * @return array{('area'|'topic'|'exam'|'enem_area'|null), string}
     */
    private function countGroup(array $activity): array
    {
        $filter = $activity['filter'];

        return match (true) {
            isset($filter['area'], $filter['exam_series']) => ['enem_area', $filter['area']],
            isset($filter['area']) => ['area', $filter['area']],
            isset($filter['topic']) => ['topic', $filter['topic']],
            isset($filter['exam']) => ['exam', $filter['exam']],
            default => [null, ''],
        };
    }

    /** @param array<string, Activity> $activities */
    private function hasSources(array $activities): bool
    {
        return array_any(array_keys($activities), fn (string $key): bool => StudyPaths::sources($key) !== []);
    }

    /** @return array{key: string, title: string, description: string, url: ?string} */
    private function choice(string $key, string $title, int $count, bool $hasSources, string $url, ?string $description = null): array
    {
        $available = $count > 0 || $hasSources;
        $summary = $count > 0
            ? trans_choice(':count questão disponível|:count questões disponíveis', $count)
            : __('Fontes públicas');

        return [
            'key' => $key, 'title' => __($title),
            'description' => $available ? ($description ?? $summary) : __('Sem questões disponíveis'),
            'url' => $available ? $url : null,
        ];
    }
}
