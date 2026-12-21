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
    public function library(ListEligibleQuestions $catalog): View
    {
        return view('exam.papers', ['editions' => $catalog->examCounts()]);
    }

    public function index(Request $request, ListEligibleQuestions $catalog): View
    {
        $actor = StudyActorFromRequest::resolve($request);
        $input = $request->query();
        $path = StudyPaths::activity($input);
        [$questions, $filters] = $catalog->filtered(($path['activity']['filter'] ?? []) + $input);

        $available = $questions->count();

        return view('exam.index', [
            'filters' => $filters,
            'context' => $path['context'] ?? [],
            'available' => $available,
            'defaultCount' => max(1, min($path['activity']['exam_count'] ?? (isset($filters['exam']) ? $available : 10), $available, StartStudySession::EXAM_MAX_ITEMS)),
            'defaultDuration' => $path['activity']['exam_duration'] ?? null,
            'maxCount' => min(StartStudySession::EXAM_MAX_ITEMS, $available),
            'maxMinutes' => StartStudySession::EXAM_MAX_MINUTES,
            'sessions' => StudySession::query()->where('user_id', $actor->userId)->where('mode', 'exam')->latest('id')->paginate(20),
        ]);
    }

    public function start(Request $request, StartStudySession $action): RedirectResponse
    {
        $input = $request->except('_token');
        $path = StudyPaths::activity($input);
        $session = $action->handle(StudyActorFromRequest::resolve($request), ($path['activity']['filter'] ?? []) + $input, 'exam');

        return to_route('exam.show', ['session' => $session->public_id] + ($path['context'] ?? []));
    }

    public function show(string $session): View
    {
        return view('exam.show', ['publicId' => $session]);
    }
}
