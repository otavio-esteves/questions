<?php

namespace App\Http\Controllers\Study;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Practice\PracticeItem;
use App\Actions\Review\ReviewAgenda;
use App\Http\StudyActorFromRequest;
use App\Models\User;
use App\Study\StudyPaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * @phpstan-import-type Goal from StudyPaths
 * @phpstan-import-type Activity from StudyPaths
 */
final class StudySelectionController
{
    public function __construct(private readonly ListEligibleQuestions $catalog) {}

    public function index(PracticeItem $practice, ReviewAgenda $agenda, Request $request, ?string $objetivo = null, ?string $profissao = null): View
    {
        $goals = StudyPaths::goals();
        $counts = $this->pathCounts($goals);
        if ($objetivo === null) {
            $actor = StudyActorFromRequest::existingActor($request);
            $sessions = $actor === null ? null : $practice->activeSessions($actor);
            $user = $request->user();

            return view('study.selection', [
                'title' => __('O que você quer estudar?'), 'back' => route('home').'#start-study', 'catalogLink' => true,
                'resume' => $sessions?->firstWhere('mode', 'practice') ?? $sessions?->first(),
                'hasDue' => $user instanceof User && $user->hasVerifiedEmail() && $agenda->dueQuestions($user->id) !== [],
                'choices' => collect($goals)->map(function (array $goal, string $key) use ($counts): array {
                    $activities = $goal['activities'] ?? array_merge(...array_column($goal['professions'] ?? [], 'activities'));
                    $count = $this->countActivities($activities, $counts);

                    return $this->choice($key, $goal['title'], $count, $this->hasSources($activities),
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
            'title' => $title, 'subtitle' => $subtitle, 'back' => $back,
            'choices' => collect($activities)->map(function (array $activity, string $key) use ($counts, $context): array {
                $count = $this->countActivities([$activity], $counts);

                return $this->choice(
                    $key, $activity['title'], $count, StudyPaths::sources($key) !== [],
                    route('study.activity', $context + ['atividade' => $key]),
                    ! isset($context['profissao']) && $count === 0 ? (string) __('Em preparação') : null,
                );
            })->values(),
        ]);
    }

    public function activity(Request $request, string $objetivo, string $atividade): View|RedirectResponse
    {
        $selected = StudyPaths::activity(['objetivo' => $objetivo, 'atividade' => $atividade] + $request->query());
        abort_unless($selected !== null && (! $request->query->has('profissao') || isset($selected['context']['profissao'])), 404);
        $context = $selected['context'];
        $choice = $selected['activity'];
        [$questions, $filters] = $this->catalog->filtered($choice['filter']);
        if (isset($filters['exam']) && $this->catalog->ambiguousEdition($questions)) {
            return to_route('paper.index', $filters);
        }

        return view('study.activity', [
            'title' => __($choice['title']), 'subtitle' => __($selected['group']),
            'context' => $context, 'filters' => $filters, 'count' => $questions->count(),
            'isInterview' => isset($context['profissao']), 'sources' => StudyPaths::sources($atividade),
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
