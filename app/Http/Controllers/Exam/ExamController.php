<?php

namespace App\Http\Controllers\Exam;

use App\Actions\Catalog\ListEligibleQuestions;
use App\Actions\Practice\StartStudySession;
use App\Http\StudyActorFromRequest;
use App\Models\StudySession;
use App\Study\StudyPaths;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ExamController
{
    public function library(Request $request, ListEligibleQuestions $catalog): View|RedirectResponse
    {
        $editions = $catalog->examCounts($request->query());
        if ($editions->currentPage() > $editions->lastPage()) {
            return redirect()->to($editions->url($editions->lastPage()));
        }

        return view('exam.papers', ['editions' => $editions]);
    }

    public function index(Request $request, ListEligibleQuestions $catalog): View|RedirectResponse
    {
        $actor = StudyActorFromRequest::existingActor($request);
        $input = $request->query();
        $path = StudyPaths::activity($input);
        [$questions, $filters] = $catalog->filtered(StartStudySession::examFilters(($path['activity']['filter'] ?? []) + $input));

        $edition = $filters['exam'] ?? null;
        if ($edition !== null && $catalog->ambiguousEdition($questions)) {
            return to_route('paper.index', $filters);
        }
        $available = $questions->count();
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

        return view('exam.index', [
            'filters' => $filters,
            'context' => $path['context'] ?? [],
            'available' => $available,
            'defaultCount' => max(1, min($defaultCount, $available, $maxCount)),
            'defaultDuration' => $duration !== null && $duration <= $maxMinutes ? $duration : null,
            'guestExpiry' => $guestExpiry?->setTimezone('America/Sao_Paulo'),
            'maxCount' => min($maxCount, $available),
            'maxMinutes' => $maxMinutes,
            'sessions' => StudySession::query()->where('user_id', $actor?->userId)->where('guest_actor_id', $actor?->guestId)
                ->where('mode', 'exam')->latest('id')->paginate(20),
        ]);
    }

    public function start(Request $request, StartStudySession $action): RedirectResponse
    {
        $input = $request->except('_token');
        $path = StudyPaths::activity($input);
        $session = StudyActorFromRequest::start($request, $action, ($path['activity']['filter'] ?? []) + $input, 'exam');

        return to_route('exam.show', ['session' => $session->public_id] + ($path['context'] ?? []));
    }

    public function show(string $session): View
    {
        return view('exam.show', ['publicId' => $session]);
    }
}
