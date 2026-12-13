<?php

namespace App\Http\Controllers\Study;

use App\Actions\Study\PersonalStudyRecords;
use App\Actions\Study\StudyPerformance;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PersonalStudyController
{
    public function performance(Request $request, StudyPerformance $performance): View
    {
        return view('study.performance', $performance->handle($this->actor($request), $request->query('from'), $request->query('through')));
    }

    public function history(Request $request, PersonalStudyRecords $records): View
    {
        return view('study.history', [
            'entries' => $records->history($this->actor($request), $request->query('outcome'), $request->query('from'), $request->query('through')),
        ]);
    }

    public function bookmarks(Request $request, PersonalStudyRecords $records): View
    {
        return view('study.bookmarks', ['entries' => $records->bookmarks($this->actor($request))]);
    }

    public function saveBookmark(Question $question, Request $request, PersonalStudyRecords $records): RedirectResponse
    {
        $records->bookmark($this->actor($request), $question, true);

        return back()->with('status', __('Questão salva nos favoritos.'));
    }

    public function removeBookmark(Question $question, Request $request, PersonalStudyRecords $records): RedirectResponse
    {
        $records->bookmark($this->actor($request), $question, false);

        return to_route('study.bookmarks')->with('status', __('Questão removida dos favoritos.'));
    }

    public function errors(Request $request, PersonalStudyRecords $records): View
    {
        return view('study.errors', ['entries' => $records->errors($this->actor($request))]);
    }

    public function resolve(Question $question, Request $request, PersonalStudyRecords $records): RedirectResponse
    {
        $records->resolveError($this->actor($request), $question);

        return to_route('study.errors')->with('status', __('Questão marcada como resolvida.'));
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }
}
