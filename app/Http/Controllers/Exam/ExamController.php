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
    public function index(Request $request, ListEligibleQuestions $catalog): View
    {
        $actor = StudyActorFromRequest::resolve($request);
        $input = $request->query();
        $path = StudyPaths::activity($input);
        [$questions, $filters] = $catalog->filtered(($path['activity']['filter'] ?? []) + $input);

        return view('exam.index', [
            'filters' => $filters,
            'context' => $path['context'] ?? [],
            'defaultCount' => $path !== null ? max(1, min(10, $questions->count())) : 10,
            'sessions' => StudySession::query()->where('user_id', $actor->userId)->where('mode', 'exam')->latest('id')->paginate(20),
        ]);
    }

    public function start(Request $request, StartStudySession $action): RedirectResponse
    {
        $input = $request->except('_token');
        $path = StudyPaths::activity($input);
        $session = $action->handle(StudyActorFromRequest::resolve($request), ($path['activity']['filter'] ?? []) + $input, 'exam');

        return to_route('exam.show', ['session' => $session->public_id] + ($path['context'] ?? []))
            ->with('study_entrance', $session->public_id);
    }

    public function show(string $session): View
    {
        return view('exam.show', ['publicId' => $session]);
    }
}
