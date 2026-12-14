<?php

namespace App\Http\Controllers\Study;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Practice\PracticeItem;
use App\Actions\Review\ReviewAgenda;
use App\Http\StudyActorFromRequest;
use App\Models\QuestionRevision;
use App\Models\User;
use App\Study\StudyPaths;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * @phpstan-import-type Goal from StudyPaths
 * @phpstan-import-type Activity from StudyPaths
 */
final class StudySelectionController
{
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
                'hasDue' => $user instanceof User && $user->hasVerifiedEmail() && $agenda->dueQuestions($user) !== [],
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

    public function activity(ListEligibleQuestions $catalog, Request $request, string $objetivo, string $atividade): View
    {
        $selected = StudyPaths::activity(['objetivo' => $objetivo, 'atividade' => $atividade] + $request->query());
        abort_unless($selected !== null && (! $request->query->has('profissao') || isset($selected['context']['profissao'])), 404);
        $context = $selected['context'];
        $choice = $selected['activity'];
        [$questions, $filters] = $catalog->filtered($choice['filter']);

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
        $keys = ['area' => [], 'topic' => [], 'exam' => []];
        foreach ($goals as $goal) {
            $activities = $goal['activities'] ?? array_merge(...array_column($goal['professions'] ?? [], 'activities'));
            foreach ($activities as $activity) {
                foreach ($activity['filter'] as $kind => $key) {
                    $keys[$kind][] = $key;
                }
            }
        }

        return [
            'area' => $this->countsFor('area', $keys['area']),
            'topic' => $this->countsFor('topic', $keys['topic']),
            'exam' => $this->countsFor('exam', $keys['exam']),
        ];
    }

    /**
     * @param  'area'|'topic'|'exam'  $kind
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    private function countsFor(string $kind, array $keys): array
    {
        $expression = $kind === 'exam'
            ? ListEligibleQuestions::EXAM_EXPRESSION
            : "taxonomy_snapshot->'{$kind}'->>'key'";

        return QuestionRevision::query()->eligible()->whereIn(DB::raw($expression), array_unique($keys))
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
            $kind = array_key_first($activity['filter']);

            return $kind === null ? 0 : ($counts[$kind][$activity['filter'][$kind]] ?? 0);
        }, $activities));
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
