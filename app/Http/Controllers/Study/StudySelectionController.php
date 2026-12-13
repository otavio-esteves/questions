<?php

namespace App\Http\Controllers\Study;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Models\User;
use App\Study\StudyPaths;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class StudySelectionController
{
    public function index(ListEligibleQuestions $catalog, Request $request, ?string $objetivo = null, ?string $profissao = null): View
    {
        $goals = StudyPaths::goals();
        if ($objetivo === null) {
            return view('study.selection', [
                'title' => __('O que você quer estudar?'), 'back' => route('home').'#start-study', 'catalogLink' => true,
                'choices' => collect($goals)->map(fn (array $goal, string $key): array => [
                    'key' => $key, 'title' => __($goal['title']), 'description' => __($goal['description']),
                    'url' => route('study.selection', ['objetivo' => $key]),
                ])->values(),
            ]);
        }

        $goal = $goals[$objetivo] ?? abort(404);
        $context = ['objetivo' => $objetivo];
        $title = __('Escolha o simulado');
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
                'choices' => collect($goal['professions'])->map(fn (array $profession, string $key): array => [
                    'key' => $key, 'title' => __($profession['title']),
                    'url' => route('study.selection', $context + ['profissao' => $key]),
                ])->values(),
            ]);
        }

        $user = $request->user();
        $canStartExam = $user instanceof User && $user->hasVerifiedEmail();

        return view('study.selection', [
            'title' => $title, 'subtitle' => $subtitle, 'back' => $back,
            'choices' => collect($activities)->map(function (array $activity, string $key) use ($catalog, $context, $canStartExam, $profissao): array {
                [$query] = $catalog->filtered($activity['filter']);
                $count = $query->count();
                $destination = $context + ['atividade' => $key];

                return [
                    'key' => $key,
                    'title' => __($activity['title']),
                    'description' => $count > 0 ? trans_choice(':count questão de prática|:count questões de prática', $count) : __('Em preparação'),
                    'practice' => $count > 0 && $profissao !== null ? $activity['filter'] + $destination : null,
                    'url' => $count > 0 ? ($canStartExam ? route('exam.index', $activity['filter'] + $destination) : route('study.activity', $destination)) : null,
                ];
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
        $count = $questions->count();

        return view('study.activity', [
            'title' => __($choice['title']), 'subtitle' => __($selected['group']),
            'context' => $context, 'filters' => $filters, 'count' => $count, 'isInterview' => isset($context['profissao']),
        ]);
    }
}
