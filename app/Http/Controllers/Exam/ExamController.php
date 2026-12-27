<?php

namespace App\Http\Controllers\Exam;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Practice\StartStudySession;
use App\Http\StudyActorFromRequest;
use App\Study\StudyPaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ExamController
{
    public function library(Request $request, ListEligibleQuestions $catalog): View|RedirectResponse
    {
        $editions = $catalog->examCounts($request->query());
        if ($editions->currentPage() > $editions->lastPage()) {
            return redirect()->to($editions->url($editions->lastPage()));
        }

        $groups = $editions->getCollection()->groupBy(fn (array $edition): string => ListEligibleQuestions::paperFamily((string) $edition['filters']['exam']));

        return view('exam.papers', ['editions' => $editions, 'groups' => $groups]);
    }

    public function index(Request $request, ListEligibleQuestions $catalog): View|RedirectResponse
    {
        $actor = StudyActorFromRequest::existingActor($request);
        $input = $request->query();
        [$questions, $filters] = $catalog->filtered(StartStudySession::examFilters(StudyPaths::selection($input)));

        $edition = $filters['exam'] ?? null;
        if ($edition !== null && $catalog->ambiguousEdition($questions)) {
            return to_route('paper.index', $filters);
        }
        $summary = ListEligibleQuestions::selectionSummary($questions);
        $available = $summary['count'];
        [$maxCount, $maxMinutes] = StartStudySession::limits($edition);
        $guestExpiry = $actor?->guestExpiresAt;
        if ($guestExpiry !== null) {
            $maxMinutes = min($maxMinutes, StartStudySession::guestMinutes(now(), $guestExpiry));
        }
        $preset = is_string($edition) ? StudyPaths::examPreset($edition) : null;
        $defaultCount = $preset['exam_count'] ?? ($edition === null ? 10 : $available);

        $duration = match ($filters['exam_day'] ?? null) {
            1 => 330,
            2 => 300,
            default => $preset['exam_duration'] ?? null,
        };
        $maxCount = min($maxCount, $available);
        $defaultCount = max(1, min($defaultCount, $maxCount));
        $defaultDuration = $duration !== null && $duration <= $maxMinutes ? $duration : null;
        $draftCount = $request->integer('draft_count');
        $draftMinutes = $request->integer('draft_minutes');
        $adjusted = [];
        if ($draftCount > 0 && $maxCount > 0) {
            $defaultCount = min($draftCount, $maxCount);
            if ($draftCount > $maxCount) {
                $adjusted[] = __('A quantidade foi ajustada para :count, o máximo desta seleção.', ['count' => $maxCount]);
            }
        }
        if ($request->boolean('untimed')) {
            $defaultDuration = null;
        } elseif ($draftMinutes >= 5) {
            $defaultDuration = $maxMinutes >= 5 ? min($draftMinutes, $maxMinutes) : null;
            if ($draftMinutes > $maxMinutes && $defaultDuration !== null) {
                $adjusted[] = __('O tempo foi limitado a :minutes minutos.', ['minutes' => $defaultDuration]);
            }
        }

        $context = StudyPaths::navigation($input);
        $catalogPage = max(0, $request->integer('catalog_page'));
        $back = StudyPaths::back($context);
        if (is_string($edition)) {
            $back = isset($context['atividade']) ? route('study.activity', $context + $filters) : route('paper.edition', $filters);
        }
        if ($catalogPage) {
            $back = route('catalog.index', $filters + $context + ['page' => $catalogPage]).'#catalog-results';
            $context['catalog_page'] = $catalogPage;
        }

        return view('exam.index', [
            'filters' => $filters,
            'context' => $context,
            'days' => $catalog->dayChoices($filters),
            'scopeTitle' => StudyPaths::scopeTitle($filters + $context) ?? __('Simulado misto'),
            'back' => $back,
            'available' => $available,
            'feedbackKind' => $summary['feedbackKind'],
            'defaultCount' => $defaultCount,
            'defaultDuration' => $defaultDuration,
            'adjusted' => $adjusted,
            'guestExpiry' => $guestExpiry?->setTimezone('America/Sao_Paulo'),
            'maxCount' => $maxCount,
            'maxMinutes' => $maxMinutes,
            'active' => $actor?->activeSessions('exam') ?? [],
            'sessions' => $actor?->sessions()->where('mode', 'exam')
                ->where(fn ($query) => $query->where('status', '<>', 'active')->orWhere('expires_at', '<=', now()))
                ->latest('id')->paginate(20)->appends($filters + $context),
        ]);
    }

    public function start(Request $request, StartStudySession $action): RedirectResponse
    {
        $input = $request->except('_token');
        $path = StudyPaths::activity($input);
        try {
            $session = StudyActorFromRequest::start($request, $action, StudyPaths::selection($input), 'exam');
        } catch (ValidationException $error) {
            if (! isset($error->errors()['sessions'])) {
                throw $error;
            }

            return to_route('practice.index')->withErrors($error->errors());
        }

        return to_route('exam.show', ['session' => $session->public_id] + ($path['context'] ?? []));
    }

    public function show(string $session, Request $request): View
    {
        $study = StudyActorFromRequest::resolve($request)->sessions()->where('mode', 'exam')
            ->where('public_id', $session)->firstOrFail();
        $context = $study->filters + $request->query();

        return view('exam.show', [
            'publicId' => $session,
            'activityTitle' => StudyPaths::title($context),
            'back' => $study->returnUrl('exam.index'),
        ]);
    }
}
